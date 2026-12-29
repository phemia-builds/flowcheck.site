<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StorePurchaseRequestRequest;
use App\Models\BudgetLine;
use App\Models\Department;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Services\DocumentNumberGeneratorService;
use App\Services\ApprovalWorkflowService;
use App\Notifications\PurchaseRequestSubmitted;
use App\Support\Notifier;
use App\Traits\LogsToAudit;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseRequestController extends Controller
{
    use LogsToAudit;
    public function __construct(
        protected DocumentNumberGeneratorService $docService,
        protected ApprovalWorkflowService $approvalService
    ) {}

    public function index(): View
    {
        $org = Auth::user()->organisation;
        $prs = PurchaseRequest::where('organisation_id', $org->id)
            ->with('department', 'requester', 'currentApprover')
            // Procurement's queue: approved and no purchase order yet.
            ->when(request('queue') === 'procurement', fn ($q) => $q->where('status', 'approved')->whereDoesntHave('purchaseOrders'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('procurement.purchase-requests.index', compact('prs'));
    }

    public function create(): View
    {
        $org = Auth::user()->organisation;
        $departments = Department::where('organisation_id', $org->id)
            ->get(['id', 'name']);

        return view('procurement.purchase-requests.create', compact('departments'));
    }

    public function store(StorePurchaseRequestRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $org = $user->organisation;

        $totalAmount = collect($request->items)->sum(fn($item) => 
            $item['quantity_requested'] * $item['unit_price_estimated']
        );

        // Budget enforcement: warn if PR would exceed department budget
        $budgetWarning = null;
        if ($request->department_id) {
            $budget = BudgetLine::where('organisation_id', $org->id)
                ->where('department_id', $request->department_id)
                ->where('fiscal_year', (string) now()->year)
                ->get();

            if ($budget->isNotEmpty()) {
                $remaining = $budget->sum('allocated_amount') - $budget->sum('committed_amount') - $budget->sum('spent_amount');
                if ($totalAmount > $remaining) {
                    $budgetWarning = sprintf(
                        'Heads up: this request (ZMW %s) exceeds the department\'s remaining %d budget of ZMW %s.',
                        number_format($totalAmount, 2),
                        now()->year,
                        number_format(max($remaining, 0), 2)
                    );
                }
            }
        }

        $pr = DB::transaction(function () use ($request, $user, $org, $totalAmount, $budgetWarning) {
            $pr = PurchaseRequest::create([
                'organisation_id' => $org->id,
                'department_id' => $request->department_id,
                'site' => $request->site,
                'requested_by' => $user->id,
                'pr_number' => $this->docService->generatePrNumber($org),
                'title' => $request->title,
                'description' => $request->description,
                'justification' => $request->justification,
                'required_by_date' => $request->required_by_date,
                'priority' => $request->priority,
                'total_estimated_amount' => $totalAmount,
                'status' => 'draft',
            ]);

            foreach ($request->items as $item) {
                PurchaseRequestItem::create([
                    'purchase_request_id' => $pr->id,
                    'description' => $item['description'],
                    'unit_of_measure' => $item['unit_of_measure'],
                    'quantity_requested' => $item['quantity_requested'],
                    'unit_price_estimated' => $item['unit_price_estimated'],
                    'total_estimated' => $item['quantity_requested'] * $item['unit_price_estimated'],
                    'category' => $item['category'] ?? null,
                ]);
            }

            if ($budgetWarning) {
                $this->logAudit('budget_exceeded_warning', $pr, [
                    'total_amount' => $totalAmount,
                    'department_id' => $request->department_id,
                ]);
            }

            $this->logAudit('created', $pr);

            return $pr;
        });

        $redirect = redirect()->route('app.purchase-requests.show', $pr)
            ->with('success', 'Purchase Request created successfully');

        if ($budgetWarning) {
            $redirect = $redirect->with('warning', $budgetWarning);
        }

        return $redirect;
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $this->authorize('view', $purchaseRequest);
        $purchaseRequest->load('items', 'requester', 'department', 'currentApprover', 'approvalLogs.approver', 'purchaseOrders');

        $stages = $this->approvalService->stages($purchaseRequest);
        $budgetLines = $this->approvalService->isBudgetStep($purchaseRequest)
            ? $this->approvalService->budgetLinesFor($purchaseRequest)
            : null;

        return view('procurement.purchase-requests.show', compact('purchaseRequest', 'stages', 'budgetLines'));
    }

    public function submit(PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->authorize('update', $purchaseRequest);

        $approver = $this->approvalService->start($purchaseRequest);
        $this->logAudit('submitted', $purchaseRequest, ['status' => $purchaseRequest->status]);

        if ($approver) {
            Notifier::send($approver, new PurchaseRequestSubmitted($purchaseRequest));
            return back()->with('success', "Submitted. Awaiting approval from {$approver->name}.");
        }

        return back()->with('success', 'Submitted. No approval workflow applies to this amount, so it was approved automatically.');
    }

    public function approve(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->authorize('approve', $purchaseRequest);
        $request->validate(['comments' => 'nullable|string|max:1000', 'budget_line_id' => 'nullable|uuid']);

        $next = $this->approvalService->approve($purchaseRequest, Auth::user(), $request->comments, $request->budget_line_id);

        $this->logAudit('approved', $purchaseRequest, ['status' => $purchaseRequest->status, 'step' => $purchaseRequest->approval_step]);

        if ($next) {
            return back()->with('success', "Approved. Forwarded to {$next->name} for the next approval step.");
        }

        return back()->with('success', 'Fully approved. Procurement can now raise an RFQ or Purchase Order.');
    }

    public function reject(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->authorize('reject', $purchaseRequest);
        $request->validate(['comments' => 'nullable|string|max:1000']);

        $this->approvalService->reject($purchaseRequest, Auth::user(), $request->comments);
        $this->logAudit('rejected', $purchaseRequest, ['comments' => $request->comments]);

        return back()->with('success', 'Purchase request rejected.');
    }
}
