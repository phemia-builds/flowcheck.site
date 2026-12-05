<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreGrnRequest;
use App\Models\GoodsReceiptNote;
use App\Models\GrnItem;
use App\Models\PurchaseOrder;
use App\Services\DocumentNumberGeneratorService;
use App\Traits\LogsToAudit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\View\View;

class GrnController extends Controller
{
    use LogsToAudit;

    public function __construct(private DocumentNumberGeneratorService $docService) {}

    public function index(): View
    {
        abort_if(!Auth::user()->can('view_grns'), 403);
        $org = Auth::user()->organisation;

        $grns = GoodsReceiptNote::where('organisation_id', $org->id)
            ->with('purchaseOrder.vendor', 'receivedByUser')
            ->latest()
            ->paginate(15);

        return view('grns.index', compact('grns'));
    }

    public function create(): View
    {
        abort_if(!Auth::user()->can('create_grns'), 403);
        $org = Auth::user()->organisation;

        $poId = request('po');
        $pos = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', ['sent', 'acknowledged', 'partially_received'])
            ->with('vendor', 'items', 'grns.items')
            ->get();

        $selectedPo = $poId ? $pos->find($poId) : null;

        return view('grns.create', compact('pos', 'selectedPo'));
    }

    public function store(StoreGrnRequest $request): RedirectResponse
    {
        $org = Auth::user()->organisation;

        $po = PurchaseOrder::where('organisation_id', $org->id)->with('items', 'grns.items')->findOrFail($request->purchase_order_id);
        abort_if(!in_array($po->status, ['sent', 'acknowledged', 'partially_received']), 422, 'Goods can only be received against a sent purchase order.');

        $grn = DB::transaction(function () use ($request, $org, $po) {
            $filePath = null;
            if ($request->hasFile('delivery_note')) {
                $filePath = $request->file('delivery_note')->store($org->id . '/grns', 'local');
            }

            $grn = GoodsReceiptNote::create([
                'organisation_id'   => $org->id,
                'purchase_order_id' => $po->id,
                'grn_number'        => $this->docService->generateGrnNumber($org),
                'received_by'       => Auth::id(),
                'received_at'       => now(),
                'status'            => 'complete',
                'notes'             => $request->notes,
                'attachments'       => $filePath ? [$filePath] : null,
            ]);

            foreach ($request->items as $item) {
                if ((float) ($item['quantity_received'] ?? 0) <= 0) {
                    continue;
                }
                abort_if(!$po->items->contains('id', $item['purchase_order_item_id']), 422, 'Item does not belong to this PO.');
                GrnItem::create([
                    'grn_id'            => $grn->id,
                    'po_item_id'        => $item['purchase_order_item_id'],
                    'quantity_received' => $item['quantity_received'],
                    'condition'         => $item['condition'] ?? 'good',
                    'notes'             => $item['notes'] ?? null,
                ]);
            }

            // Compare cumulative receipts (all GRNs, accepted goods) against what was ordered.
            $po->load('grns.items');
            $fullyReceived = $po->items->every(function ($poItem) use ($po) {
                $received = $po->grns->flatMap->items
                    ->where('po_item_id', $poItem->id)
                    ->where('condition', '!=', 'rejected')
                    ->sum('quantity_received');
                return $received >= (float) $poItem->quantity_ordered;
            });

            $grn->update(['status' => $fullyReceived ? 'complete' : 'partial']);
            $po->update(['status' => $fullyReceived ? 'received' : 'partially_received']);

            return $grn;
        });

        $this->logAudit('created', $grn, ['grn_number' => $grn->grn_number]);

        // Invoices that arrived before the goods are re-matched now that a receipt exists.
        $matcher = app(\App\Services\ThreeWayMatchingService::class);
        \App\Models\Invoice::where('purchase_order_id', $po->id)
            ->whereNotIn('status', ['approved_for_payment', 'paid'])
            ->get()
            ->each(fn ($inv) => $matcher->matchInvoice($inv));

        return redirect()->route('app.grns.show', $grn)
            ->with('success', 'GRN ' . $grn->grn_number . ' recorded successfully.');
    }

    public function show(GoodsReceiptNote $grn): View
    {
        abort_if(!Auth::user()->can('view_grns'), 403);
        abort_if($grn->organisation_id !== Auth::user()->organisation_id, 403);

        $grn->load('purchaseOrder.vendor', 'items.poItem', 'receivedByUser');

        return view('grns.show', compact('grn'));
    }

    public function pdf(GoodsReceiptNote $grn)
    {
        abort_if(!Auth::user()->can('view_grns'), 403);
        abort_if($grn->organisation_id !== Auth::user()->organisation_id, 403);
        $grn->load('purchaseOrder.vendor', 'items.poItem', 'receivedByUser');
        $org = Auth::user()->organisation;

        $pdf = Pdf::loadView('pdf.grn', compact('grn', 'org'))->setPaper('a4');
        return $pdf->download($grn->grn_number . '.pdf');
    }
}
