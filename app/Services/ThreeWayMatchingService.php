<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceMatchingResult;
use Illuminate\Support\Facades\DB;

/**
 * Three-way match: Purchase Order (what we agreed to pay) vs Goods Receipt
 * (what actually arrived in acceptable condition) vs Invoice (what the
 * supplier is billing).
 *
 * Invoices are captured at header level, so the invoice total is compared
 * with the value of goods received (received qty x PO unit price). Each PO
 * line gets a result row so finance can see exactly where a gap comes from.
 * Re-running is idempotent: previous results for the invoice are replaced.
 */
class ThreeWayMatchingService
{
    public const DEFAULT_TOLERANCE_PCT = 2.0;

    public function matchInvoice(Invoice $invoice): array
    {
        $invoice->loadMissing('purchaseOrder.items', 'purchaseOrder.grns.items', 'organisation');
        $po = $invoice->purchaseOrder;

        if (!$po) {
            $invoice->update(['status' => 'pending_matching', 'matching_status' => 'unmatched']);
            return ['matched' => false, 'status' => 'pending_matching', 'reason' => 'No purchase order linked to this invoice.'];
        }

        $tolerance = (float) ($invoice->organisation?->settings['match_tolerance_pct'] ?? self::DEFAULT_TOLERANCE_PCT);
        $grnItems = $po->grns->flatMap->items->where('condition', '!=', 'rejected');
        $latestGrn = $po->grns->sortByDesc('received_at')->first();

        if ($grnItems->isEmpty()) {
            DB::transaction(function () use ($invoice) {
                $invoice->matchingResults()->delete();
                $invoice->update(['status' => 'pending_matching', 'matching_status' => 'unmatched']);
            });
            return ['matched' => false, 'status' => 'pending_matching', 'reason' => 'No goods have been received against this PO yet. Matching will run automatically when a GRN is recorded.'];
        }

        $receivedValue = 0.0;
        $lines = [];
        foreach ($po->items as $poItem) {
            $qtyReceived = (float) $grnItems->where('po_item_id', $poItem->id)->sum('quantity_received');
            $receivedValue += $qtyReceived * (float) $poItem->unit_price;
            $lines[] = [$poItem, $qtyReceived];
        }

        $invoiceTotal = (float) $invoice->total_amount;
        $ratio = $receivedValue > 0 ? $invoiceTotal / $receivedValue : INF;
        $variancePct = $receivedValue > 0 ? ($ratio - 1) * 100 : 100;
        $priceOk = $receivedValue > 0 && abs($variancePct) <= $tolerance;
        $withinPo = $invoiceTotal <= (float) $po->total_amount * (1 + $tolerance / 100);

        $results = [];
        $allMatched = $priceOk && $withinPo;

        $anyShort = collect($lines)->contains(fn ($l) => $l[1] < (float) $l[0]->quantity_ordered);

        DB::transaction(function () use ($invoice, $po, $latestGrn, $lines, $ratio, $tolerance, $anyShort, &$results, &$allMatched) {
            $invoice->matchingResults()->delete();

            foreach ($lines as [$poItem, $qtyReceived]) {
                $impliedUnit = is_finite($ratio) ? round((float) $poItem->unit_price * $ratio, 2) : 0;
                $qtyMatch = $qtyReceived > 0;
                $priceMatch = is_finite($ratio) && abs(($ratio - 1) * 100) <= $tolerance;

                $notes = [];
                if ($qtyReceived <= 0) {
                    $notes[] = 'Nothing received yet on this line.';
                } elseif ($qtyReceived < (float) $poItem->quantity_ordered) {
                    $notes[] = sprintf('Partially received: %s of %s %s.', $this->n($qtyReceived), $this->n($poItem->quantity_ordered), $poItem->unit_of_measure);
                }
                if (!$priceMatch && is_finite($ratio) && !$anyShort) {
                    $notes[] = sprintf('Billed at about ZMW %s/unit vs PO price ZMW %s.', number_format($impliedUnit, 2), number_format($poItem->unit_price, 2));
                }

                $results[] = InvoiceMatchingResult::create([
                    'invoice_id'     => $invoice->id,
                    'po_id'          => $po->id,
                    'grn_id'         => $latestGrn?->id,
                    'qty_invoiced'   => $qtyReceived,
                    'qty_ordered'    => $poItem->quantity_ordered,
                    'qty_received'   => $qtyReceived,
                    'price_invoiced' => $impliedUnit,
                    'price_po'       => $poItem->unit_price,
                    'qty_match'      => $qtyMatch,
                    'price_match'    => $priceMatch,
                    'notes'          => $poItem->description . ($notes ? ' — ' . implode(' ', $notes) : ''),
                    'checked_at'     => now(),
                ]);
            }

            $invoice->update([
                'matching_status' => $allMatched ? 'matched' : 'failed',
                'status'          => $allMatched ? 'matched' : 'discrepancy',
            ]);
        });

        $reason = $allMatched
            ? sprintf('Invoice agrees with goods received (variance %+.1f%%, tolerance ±%.1f%%).', $variancePct, $tolerance)
            : (!$withinPo
                ? sprintf('Invoice ZMW %s exceeds the PO value of ZMW %s.', number_format($invoiceTotal, 2), number_format($po->total_amount, 2))
                : sprintf('Invoice ZMW %s vs goods received worth ZMW %s (%+.1f%%, tolerance ±%.1f%%).%s', number_format($invoiceTotal, 2), number_format($receivedValue, 2), $variancePct, $tolerance, $anyShort ? ' Some goods have not been delivered yet.' : ''));

        return [
            'matched'        => $allMatched,
            'status'         => $allMatched ? 'matched' : 'discrepancy',
            'received_value' => round($receivedValue, 2),
            'variance_pct'   => round($variancePct, 2),
            'reason'         => $reason,
            'results'        => $results,
        ];
    }

    /** Summary for display without re-running the match. */
    public function summary(Invoice $invoice): ?array
    {
        $po = $invoice->purchaseOrder;
        if (!$po) {
            return null;
        }
        $invoice->loadMissing('purchaseOrder.items', 'purchaseOrder.grns.items');
        $grnItems = $po->grns->flatMap->items->where('condition', '!=', 'rejected');
        $receivedValue = $po->items->sum(fn ($i) => (float) $grnItems->where('po_item_id', $i->id)->sum('quantity_received') * (float) $i->unit_price);

        return [
            'po_total'       => (float) $po->total_amount,
            'received_value' => round($receivedValue, 2),
            'invoice_total'  => (float) $invoice->total_amount,
            'variance'       => round((float) $invoice->total_amount - $receivedValue, 2),
            'variance_pct'   => $receivedValue > 0 ? round(((float) $invoice->total_amount / $receivedValue - 1) * 100, 2) : null,
            'tolerance_pct'  => (float) ($invoice->organisation?->settings['match_tolerance_pct'] ?? self::DEFAULT_TOLERANCE_PCT),
        ];
    }

    public function canApproveForPayment(Invoice $invoice): bool
    {
        return $invoice->matching_status === 'matched';
    }

    private function n($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    }
}
