<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreRfqRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\Vendor;
use App\Models\VendorQuote;
use App\Services\DocumentNumberGeneratorService;
use App\Traits\LogsToAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;

class RfqController extends Controller
{
    use LogsToAudit;

    public function __construct(private DocumentNumberGeneratorService $docService) {}

    public function index(): View
    {
        abort_if(!Auth::user()->can('view_rfqs'), 403);
        $org = Auth::user()->organisation;

        $rfqs = Rfq::where('organisation_id', $org->id)
            ->withCount('quotes')
            ->with('createdBy')
            ->latest()
            ->paginate(15);

        return view('rfqs.index', compact('rfqs'));
    }

    public function create(): View
    {
        abort_if(!Auth::user()->can('create_rfqs'), 403);
        $org = Auth::user()->organisation;

        $prs = PurchaseRequest::where('organisation_id', $org->id)
            ->where('status', 'approved')
            ->get(['id', 'pr_number', 'title']);

        $vendors = Vendor::where('organisation_id', $org->id)
            ->where('is_approved', true)
            ->get(['id', 'name', 'email']);

        return view('rfqs.create', compact('prs', 'vendors'));
    }

    public function store(StoreRfqRequest $request): RedirectResponse
    {
        $org = Auth::user()->organisation;

        $rfq = DB::transaction(function () use ($request, $org) {
            $rfq = Rfq::create([
                'organisation_id'    => $org->id,
                'purchase_request_id'=> $request->purchase_request_id,
                'rfq_number'         => $this->docService->generateRfqNumber($org),
                'title'              => $request->title,
                'description'        => $request->description,
                'deadline'           => $request->deadline,
                'status'             => 'sent',
                'created_by'         => Auth::id(),
            ]);

            $rfq->vendors()->attach(collect($request->vendor_ids)->mapWithKeys(fn ($id) => [$id => ['sent_at' => now()]])->all());
            return $rfq;
        });

        $this->logAudit('created', $rfq, ['rfq_number' => $rfq->rfq_number]);

        return redirect()->route('app.rfqs.show', $rfq)
            ->with('success', 'RFQ ' . $rfq->rfq_number . ' created and sent to vendors.');
    }

    public function show(Rfq $rfq): View
    {
        abort_if(!Auth::user()->can('view_rfqs'), 403);
        abort_if($rfq->organisation_id !== Auth::user()->organisation_id, 403);

        $rfq->load('vendors', 'quotes.vendor', 'purchaseRequest.items', 'createdBy');

        // SI 68 margin of preference: non-local bids are loaded by the margin for evaluation.
        $margin = (float) (Auth::user()->organisation->settings['local_preference_margin'] ?? 15);
        $ranked = $rfq->quotes
            ->map(function ($q) use ($margin) {
                $q->is_local = $q->vendor?->isLocalContent() ?? false;
                $q->evaluated_amount = $q->is_local ? (float) $q->total_amount : (float) $q->total_amount * (1 + $margin / 100);
                return $q;
            })
            ->sortBy('evaluated_amount')
            ->values();

        $lowestRaw = $ranked->min('total_amount');
        $quotedVendorIds = $rfq->quotes->pluck('vendor_id');
        $pendingVendors = $rfq->vendors->whereNotIn('id', $quotedVendorIds);

        return view('rfqs.show', compact('rfq', 'ranked', 'margin', 'lowestRaw', 'pendingVendors'));
    }

    /** Record a quotation received from an invited vendor (email, WhatsApp, hand delivery). */
    public function storeQuote(Request $request, Rfq $rfq): RedirectResponse
    {
        abort_if(!Auth::user()->can('create_rfqs'), 403);
        abort_if($rfq->organisation_id !== Auth::user()->organisation_id, 403);
        abort_if(!in_array($rfq->status, ['sent', 'closed']), 422, 'Quotes can only be recorded on open or closed RFQs.');

        $data = $request->validate([
            'vendor_id'     => ['required', 'uuid', Rule::in($rfq->vendors->pluck('id')->all())],
            'total_amount'  => ['required', 'numeric', 'min:0.01'],
            'validity_date' => ['nullable', 'date'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ], ['vendor_id.in' => 'Select one of the vendors invited to this RFQ.']);

        $quote = VendorQuote::updateOrCreate(
            ['rfq_id' => $rfq->id, 'vendor_id' => $data['vendor_id']],
            $data + ['rfq_id' => $rfq->id]
        );
        $rfq->vendors()->updateExistingPivot($data['vendor_id'], ['responded_at' => now()]);

        $this->logAudit('quote_recorded', $rfq, ['vendor_id' => $data['vendor_id'], 'amount' => $data['total_amount']]);

        return back()->with('success', 'Quote recorded for ' . $quote->vendor->name . '.');
    }

    public function close(Rfq $rfq): RedirectResponse
    {
        abort_if(!Auth::user()->can('close_rfqs'), 403);
        abort_if($rfq->organisation_id !== Auth::user()->organisation_id, 403);

        $rfq->update(['status' => 'closed']);
        $this->logAudit('closed', $rfq);

        return redirect()->back()->with('success', 'RFQ closed. Compare quotes below and award to create a Purchase Order.');
    }

    public function selectQuote(Rfq $rfq, VendorQuote $quote): RedirectResponse
    {
        abort_if(!Auth::user()->can('create_purchase_orders'), 403);
        abort_if($rfq->organisation_id !== Auth::user()->organisation_id, 403);
        abort_if($quote->rfq_id !== $rfq->id, 404);
        abort_if($rfq->status === 'awarded', 422, 'This RFQ has already been awarded.');

        $po = DB::transaction(function () use ($rfq, $quote) {
            $org = Auth::user()->organisation;
            $rfq->loadMissing('purchaseRequest.items');
            $prItems = $rfq->purchaseRequest?->items ?? collect();

            $po = PurchaseOrder::create([
                'organisation_id'     => $org->id,
                'purchase_request_id' => $rfq->purchase_request_id,
                'vendor_id'           => $quote->vendor_id,
                'po_number'           => $this->docService->generatePoNumber($org),
                'status'              => 'draft',
                'payment_terms'       => $quote->vendor->payment_terms ?: 'Net 30',
                'delivery_address'    => $rfq->purchaseRequest?->site,
                'total_amount'        => $quote->total_amount,
            ]);

            // Spread the quoted total across the requisition lines pro rata to their estimates.
            $estimate = (float) $prItems->sum('total_estimated');
            if ($prItems->isNotEmpty() && $estimate > 0) {
                $factor = (float) $quote->total_amount / $estimate;
                foreach ($prItems as $item) {
                    $unit = round((float) $item->unit_price_estimated * $factor, 2);
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $po->id,
                        'description'       => $item->description,
                        'unit_of_measure'   => $item->unit_of_measure,
                        'quantity_ordered'  => $item->quantity_requested,
                        'unit_price'        => $unit,
                        'total'             => round($unit * (float) $item->quantity_requested, 2),
                    ]);
                }
                $po->update(['total_amount' => $po->items()->sum('total')]);
            } else {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'description'       => $rfq->title,
                    'unit_of_measure'   => 'lot',
                    'quantity_ordered'  => 1,
                    'unit_price'        => $quote->total_amount,
                    'total'             => $quote->total_amount,
                ]);
            }

            $rfq->update(['status' => 'awarded']);
            $quote->update(['is_awarded' => true, 'awarded_by' => Auth::id(), 'awarded_at' => now()]);
            $rfq->purchaseRequest?->update(['status' => 'converted_to_po']);

            return $po;
        });

        $this->logAudit('quote_selected', $rfq, ['vendor_id' => $quote->vendor_id, 'po_number' => $po->po_number]);

        return redirect()->route('app.purchase-orders.show', $po)
            ->with('success', 'Quote awarded. Draft PO ' . $po->po_number . ' created; approve it to send to the vendor.');
    }
}
