<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Services\DocumentNumberGeneratorService;
use App\Services\ThreeWayMatchingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Notifications\InvoiceUploaded;
use App\Support\Notifier;
use App\Traits\LogsToAudit;

class InvoiceController extends Controller
{
    use LogsToAudit;

    public function __construct(
        protected DocumentNumberGeneratorService $docService,
        protected ThreeWayMatchingService $matchingService
    ) {}

    public function index(): View
    {
        $org = Auth::user()->organisation;
        $invoices = Invoice::where('organisation_id', $org->id)
            ->with('vendor', 'purchaseOrder')
            ->latest()
            ->paginate(15);

        return view('finance.invoices.index', compact('invoices'));
    }

    public function create(): View
    {
        $org = Auth::user()->organisation;
        $purchaseOrders = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', ['sent', 'acknowledged', 'partially_received', 'received'])
            ->with('vendor:id,name')
            ->get(['id', 'po_number', 'vendor_id', 'total_amount']);
        $vendors = Vendor::where('organisation_id', $org->id)
            ->where('is_approved', true)
            ->get(['id', 'name']);

        return view('finance.invoices.create', compact('purchaseOrders', 'vendors'));
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $org = Auth::user()->organisation;

        if ($request->purchase_order_id) {
            $po = PurchaseOrder::where('organisation_id', $org->id)->findOrFail($request->purchase_order_id);
            if ($po->vendor_id !== $request->vendor_id) {
                return back()->withInput()->withErrors(['vendor_id' => 'The vendor must match the vendor on ' . $po->po_number . '.']);
            }
        }

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store("invoices/{$org->id}", 'local')
            : null;

        $invoice = Invoice::create([
            'organisation_id' => $org->id,
            'vendor_id' => $request->vendor_id,
            'purchase_order_id' => $request->purchase_order_id,
            'invoice_number' => $request->invoice_number,
            'internal_invoice_number' => $this->docService->generateInvoiceNumber($org),
            'invoice_date' => $request->invoice_date,
            'due_date' => $request->due_date,
            'total_amount' => $request->total_amount,
            'status' => 'received',
            'file_path' => $filePath,
        ] + array_filter($request->only('smart_invoice_mark_id')));
        $this->logAudit('created', $invoice, ['amount' => $invoice->total_amount]);

        $result = $this->matchingService->matchInvoice($invoice);

        $approvers = User::where('organisation_id', $org->id)->role('cfo')->where('is_active', true)->get();
        Notifier::send($approvers, new InvoiceUploaded($invoice));

        return redirect()->route('app.invoices.show', $invoice)
            ->with($result['matched'] ? 'success' : 'warning', 'Invoice captured. ' . ($result['reason'] ?? ''));
    }

    public function show(Invoice $invoice): View
    {
        $this->authorize('view', $invoice);
        $invoice->load('vendor', 'purchaseOrder.grns', 'matchingResults');
        $summary = $this->matchingService->summary($invoice);

        return view('finance.invoices.show', compact('invoice', 'summary'));
    }

    public function rematch(Invoice $invoice): RedirectResponse
    {
        $this->authorize('view', $invoice);
        abort_if(in_array($invoice->status, ['approved_for_payment', 'paid']), 422, 'Approved invoices cannot be re-matched.');

        $result = $this->matchingService->matchInvoice($invoice);
        $this->logAudit('rematched', $invoice, ['matching_status' => $invoice->matching_status]);

        return back()->with($result['matched'] ? 'success' : 'warning', $result['reason'] ?? 'Matching re-run.');
    }

    public function markId(\Illuminate\Http\Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('view', $invoice);
        abort_if(!Auth::user()->hasAnyRole(['cfo', 'finance_officer', 'procurement_manager', 'org_admin']), 403);
        $data = $request->validate(['smart_invoice_mark_id' => 'required|string|max:100']);

        $invoice->update($data);
        $this->logAudit('smart_invoice_recorded', $invoice);

        return back()->with('success', 'Smart Invoice Mark ID saved.');
    }

    public function approve(Invoice $invoice): RedirectResponse
    {
        $this->authorize('approve', $invoice);

        // Paying without a Mark ID is allowed (not every supplier charges VAT), but never by accident.
        if (!$invoice->smart_invoice_mark_id && !request()->boolean('without_mark_id')) {
            return back()->with('error', 'This invoice has no Smart Invoice Mark ID. Add it, or tick the box to approve without claiming VAT.');
        }

        $invoice->update(['status' => 'approved_for_payment']);
        $this->logAudit('approved_for_payment', $invoice);

        return redirect()->back()->with('success', 'Invoice approved for payment.');
    }

    public function markPaid(Invoice $invoice): RedirectResponse
    {
        abort_if(!Auth::user()->hasAnyRole(['cfo', 'finance_officer', 'org_admin']), 403);
        abort_if($invoice->organisation_id !== Auth::user()->organisation_id, 403);
        abort_if($invoice->status !== 'approved_for_payment', 422, 'Only invoices approved for payment can be marked as paid.');

        $invoice->update(['status' => 'paid']);
        $this->logAudit('paid', $invoice);

        return back()->with('success', 'Invoice marked as paid.');
    }

    public function file(Invoice $invoice)
    {
        $this->authorize('view', $invoice);
        abort_if(!$invoice->file_path || !\Illuminate\Support\Facades\Storage::disk('local')->exists($invoice->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->download($invoice->file_path);
    }

    public function pdf(Invoice $invoice)
    {
        $this->authorize('view', $invoice);
        $invoice->load('vendor', 'purchaseOrder');
        $org = Auth::user()->organisation;

        $pdf = Pdf::loadView('pdf.invoice', compact('invoice', 'org'))->setPaper('a4');

        return $pdf->download($invoice->internal_invoice_number . '.pdf');
    }
}
