<?php

namespace App\Mcp;

use App\Models\Department;
use App\Models\GrnItem;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ApprovalWorkflowService;
use App\Services\ThreeWayMatchingService;
use App\Traits\LogsToAudit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * The tools an AI assistant can call over MCP. Every tool is scoped to the
 * token owner's organisation and checks the same permissions as the web UI.
 */
class ProcurementTools
{
    use LogsToAudit;

    public function __construct(
        private ApprovalWorkflowService $approvals,
        private ThreeWayMatchingService $matching,
    ) {}

    /** Tool definitions as returned by tools/list. */
    public function definitions(): array
    {
        $read = ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false];
        $write = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false];
        $period = [
            'from' => ['type' => 'string', 'format' => 'date', 'description' => 'Start date (YYYY-MM-DD). Defaults to 1 January this year.'],
            'to'   => ['type' => 'string', 'format' => 'date', 'description' => 'End date (YYYY-MM-DD). Defaults to today.'],
        ];

        return [
            $this->tool('get_dashboard_summary', 'Procurement dashboard',
                'Headline numbers for the organisation: approvals waiting on the caller, open requests, open purchase orders, invoices on hold, year-to-date committed spend and local-content share against target. Amounts are in ZMW.',
                [], [], $read),
            $this->tool('list_my_pending_approvals', 'My pending approvals',
                'Purchase requests currently waiting for the caller to approve or reject.',
                [], [], $read),
            $this->tool('list_purchase_requests', 'List purchase requests',
                'Search purchase requests. Statuses: draft, under_review, approved, rejected, converted_to_po.',
                [
                    'status' => ['type' => 'string', 'enum' => ['draft', 'submitted', 'under_review', 'approved', 'rejected', 'converted_to_po']],
                    'search' => ['type' => 'string', 'description' => 'Matches PR number, title or site.'],
                    'limit'  => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                ], [], $read),
            $this->tool('get_purchase_request', 'Get a purchase request',
                'Full detail of one purchase request: line items, approval history and who it is waiting on.',
                ['pr_number' => ['type' => 'string', 'description' => 'e.g. PR-2026-00004']], ['pr_number'], $read),
            $this->tool('approve_purchase_request', 'Approve a purchase request',
                'Approve a purchase request that is waiting on the caller. Moves it to the next approver, or fully approves it and commits budget on the last step. Confirm with the user before calling.',
                [
                    'pr_number' => ['type' => 'string'],
                    'comments'  => ['type' => 'string', 'maxLength' => 1000],
                ], ['pr_number'], $write),
            $this->tool('reject_purchase_request', 'Reject a purchase request',
                'Reject a purchase request that is waiting on the caller. A reason is required and is sent to the requester. Confirm with the user before calling.',
                [
                    'pr_number' => ['type' => 'string'],
                    'reason'    => ['type' => 'string', 'minLength' => 3, 'maxLength' => 1000],
                ], ['pr_number', 'reason'], $write + ['destructiveHint' => true]),
            $this->tool('get_purchase_order_status', 'Purchase order status',
                'Delivery and invoicing status of a purchase order: quantity ordered vs received per line, goods receipts and invoices with their match result.',
                ['po_number' => ['type' => 'string', 'description' => 'e.g. PO-2026-00003']], ['po_number'], $read),
            $this->tool('list_invoices_on_hold', 'Invoices on hold',
                'Supplier invoices held by 3-way matching because they do not agree with what was ordered and received, with the reason and amount at stake.',
                [], [], $read),
            $this->tool('get_spend_summary', 'Spend summary',
                'Committed purchase-order spend for a period, by department and top suppliers. Amounts in ZMW.',
                $period, [], $read),
            $this->tool('get_local_content_report', 'Local content report',
                'Spend with citizen-owned and citizen-empowered suppliers versus the organisation\'s target, by ownership category and by core / non-core supply (Statutory Instrument No. 68 of 2025).',
                $period, [], $read),
            $this->tool('search_vendors', 'Search suppliers',
                'Find suppliers by name, ownership category or province.',
                [
                    'query'      => ['type' => 'string', 'description' => 'Part of the supplier name.'],
                    'local_only' => ['type' => 'boolean', 'description' => 'Only citizen-owned or citizen-empowered suppliers.'],
                    'province'   => ['type' => 'string'],
                    'limit'      => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                ], [], $read),
        ];
    }

    /** Tools that change data need a token with the mcp:write ability. */
    public function isWrite(string $name): bool
    {
        return in_array($name, ['approve_purchase_request', 'reject_purchase_request'], true);
    }

    public function exists(string $name): bool
    {
        return method_exists($this, 'tool_' . $name) && collect($this->definitions())->contains('name', $name);
    }

    /** @return array Structured result. Throws ToolError for user-facing failures. */
    public function call(string $name, array $args, User $user): array
    {
        return $this->{'tool_' . $name}($args, $user);
    }

    // ── Tools ──────────────────────────────────────────────────────────────

    private function tool_get_dashboard_summary(array $a, User $user): array
    {
        $org = $user->organisation;
        $yearStart = now()->startOfYear();

        $pos = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->where('created_at', '>=', $yearStart)
            ->with('vendor:id,ownership_category')
            ->get(['id', 'vendor_id', 'total_amount']);
        $total = (float) $pos->sum('total_amount');
        $local = (float) $pos->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount');
        $onHold = Invoice::where('organisation_id', $org->id)->where('status', 'discrepancy');

        return [
            'organisation' => $org->name,
            'currency' => $org->currency ?? 'ZMW',
            'waiting_on_you' => PurchaseRequest::where('organisation_id', $org->id)
                ->where('current_approver_id', $user->id)->whereIn('status', ['submitted', 'under_review'])->count(),
            'requests_in_approval' => PurchaseRequest::where('organisation_id', $org->id)
                ->whereIn('status', ['submitted', 'under_review'])->count(),
            'open_purchase_orders' => PurchaseOrder::where('organisation_id', $org->id)
                ->whereIn('status', ['draft', 'approved', 'sent', 'acknowledged', 'partially_received'])->count(),
            'invoices_on_hold' => (clone $onHold)->count(),
            'invoices_on_hold_value' => (float) (clone $onHold)->sum('total_amount'),
            'invoices_awaiting_payment_approval' => Invoice::where('organisation_id', $org->id)->where('status', 'matched')->count(),
            'committed_spend_ytd' => $total,
            'local_content_spend_ytd' => $local,
            'local_content_pct' => $total > 0 ? round($local / $total * 100, 1) : 0,
            'local_content_target_pct' => (float) ($org->settings['local_content_target_pct'] ?? 20),
        ];
    }

    private function tool_list_my_pending_approvals(array $a, User $user): array
    {
        $prs = PurchaseRequest::where('organisation_id', $user->organisation_id)
            ->where('current_approver_id', $user->id)
            ->whereIn('status', ['submitted', 'under_review'])
            ->with('requester:id,name', 'department:id,name')
            ->oldest()
            ->get();

        return ['count' => $prs->count(), 'purchase_requests' => $prs->map(fn ($pr) => $this->prSummary($pr))->all()];
    }

    private function tool_list_purchase_requests(array $a, User $user): array
    {
        $this->need($user, 'view_purchase_requests');
        $limit = min(max((int) ($a['limit'] ?? 20), 1), 50);

        $q = PurchaseRequest::where('organisation_id', $user->organisation_id)
            ->with('requester:id,name', 'department:id,name', 'currentApprover:id,name')
            ->latest();
        if (!empty($a['status'])) {
            $q->where('status', $a['status']);
        }
        if (!empty($a['search'])) {
            $term = '%' . $a['search'] . '%';
            $q->where(fn ($w) => $w->where('pr_number', 'like', $term)->orWhere('title', 'like', $term)->orWhere('site', 'like', $term));
        }

        $prs = $q->limit($limit)->get();
        return ['count' => $prs->count(), 'purchase_requests' => $prs->map(fn ($pr) => $this->prSummary($pr))->all()];
    }

    private function tool_get_purchase_request(array $a, User $user): array
    {
        $this->need($user, 'view_purchase_requests');
        $pr = $this->findPr($a, $user);
        $pr->load('items', 'approvalLogs.approver:id,name', 'requester:id,name', 'department:id,name', 'currentApprover:id,name', 'purchaseOrders:id,purchase_request_id,po_number,status');

        return $this->prSummary($pr) + [
            'description' => $pr->description,
            'justification' => $pr->justification,
            'approval_step' => (int) $pr->approval_step + 1,
            'approval_steps_total' => $this->approvals->totalSteps($pr),
            'can_you_approve' => $user->can('approve', $pr),
            'items' => $pr->items->map(fn ($i) => [
                'description' => $i->description,
                'quantity' => (float) $i->quantity_requested,
                'unit' => $i->unit_of_measure,
                'unit_price_estimated' => (float) $i->unit_price_estimated,
                'total_estimated' => (float) $i->total_estimated,
            ])->all(),
            'approval_history' => $pr->approvalLogs->sortBy('timestamp')->map(fn ($l) => [
                'step' => $l->step_number,
                'by' => $l->approver?->name,
                'action' => $l->action,
                'comments' => $l->comments,
                'at' => optional($l->timestamp)->toIso8601String(),
            ])->values()->all(),
            'purchase_orders' => $pr->purchaseOrders->map(fn ($po) => ['po_number' => $po->po_number, 'status' => $po->status])->all(),
        ];
    }

    private function tool_approve_purchase_request(array $a, User $user): array
    {
        $pr = $this->findPr($a, $user);
        if (!$user->can('approve', $pr)) {
            throw new ToolError("{$pr->pr_number} is not waiting on your approval (status: {$pr->status}, waiting on: " . ($pr->currentApprover?->name ?? 'nobody') . ').');
        }

        if ($this->approvals->isBudgetStep($pr)) {
            throw new ToolError("{$pr->pr_number} is waiting for budget allocation. Choose the budget line in the web app.");
        }

        Auth::setUser($user);
        $next = $this->approvals->approve($pr, $user, $a['comments'] ?? null);
        $this->logAudit('approved', $pr, ['status' => $pr->status, 'step' => $pr->approval_step, 'via' => 'mcp']);

        return [
            'pr_number' => $pr->pr_number,
            'status' => $pr->fresh()->status,
            'message' => $next
                ? "Approved. Forwarded to {$next->name} for the next approval step."
                : 'Fully approved. Budget committed; procurement can now raise an RFQ or purchase order.',
        ];
    }

    private function tool_reject_purchase_request(array $a, User $user): array
    {
        $pr = $this->findPr($a, $user);
        $reason = trim((string) ($a['reason'] ?? ''));
        if (mb_strlen($reason) < 3) {
            throw new ToolError('A reason is required to reject a purchase request.');
        }
        if (!$user->can('reject', $pr)) {
            throw new ToolError("{$pr->pr_number} is not waiting on your approval (status: {$pr->status}).");
        }

        Auth::setUser($user);
        $this->approvals->reject($pr, $user, mb_substr($reason, 0, 1000));
        $this->logAudit('rejected', $pr, ['comments' => $reason, 'via' => 'mcp']);

        return ['pr_number' => $pr->pr_number, 'status' => 'rejected', 'message' => 'Rejected. The requester has been notified.'];
    }

    private function tool_get_purchase_order_status(array $a, User $user): array
    {
        $this->need($user, 'view_purchase_orders');
        $number = trim((string) ($a['po_number'] ?? ''));
        $po = PurchaseOrder::where('organisation_id', $user->organisation_id)->where('po_number', $number)
            ->with('vendor', 'items', 'grns', 'invoices', 'purchaseRequest:id,pr_number')
            ->first() ?? throw new ToolError("No purchase order {$number} found.");

        $received = GrnItem::whereIn('po_item_id', $po->items->pluck('id'))
            ->where('condition', '!=', 'rejected')
            ->selectRaw('po_item_id, sum(quantity_received) as qty')->groupBy('po_item_id')->pluck('qty', 'po_item_id');

        return [
            'po_number' => $po->po_number,
            'status' => $po->status,
            'supplier' => $po->vendor?->name,
            'supplier_local' => (bool) $po->vendor?->isLocalContent(),
            'purchase_request' => $po->purchaseRequest?->pr_number,
            'total_amount' => (float) $po->total_amount,
            'expected_delivery_date' => $po->expected_delivery_date?->toDateString(),
            'lines' => $po->items->map(fn ($i) => [
                'description' => $i->description,
                'unit' => $i->unit_of_measure,
                'ordered' => (float) $i->quantity_ordered,
                'received' => (float) ($received[$i->id] ?? 0),
                'outstanding' => max(0, (float) $i->quantity_ordered - (float) ($received[$i->id] ?? 0)),
                'unit_price' => (float) $i->unit_price,
            ])->all(),
            'goods_receipts' => $po->grns->map(fn ($g) => [
                'grn_number' => $g->grn_number, 'status' => $g->status, 'received_at' => optional($g->received_at)->toDateString(),
            ])->all(),
            'invoices' => $po->invoices->map(fn ($inv) => [
                'invoice_number' => $inv->invoice_number,
                'internal_number' => $inv->internal_invoice_number,
                'amount' => (float) $inv->total_amount,
                'status' => $inv->status,
                'match' => $inv->matching_status,
            ])->all(),
        ];
    }

    private function tool_list_invoices_on_hold(array $a, User $user): array
    {
        $this->need($user, 'view_invoices');
        $invoices = Invoice::where('organisation_id', $user->organisation_id)
            ->where('status', 'discrepancy')
            ->with('vendor:id,name', 'purchaseOrder:id,po_number,total_amount', 'matchingResults')
            ->oldest('invoice_date')
            ->get();

        return [
            'count' => $invoices->count(),
            'total_value' => (float) $invoices->sum('total_amount'),
            'invoices' => $invoices->map(function ($inv) {
                $s = $this->matching->summary($inv);
                return [
                    'internal_number' => $inv->internal_invoice_number,
                    'supplier_invoice_number' => $inv->invoice_number,
                    'supplier' => $inv->vendor?->name,
                    'po_number' => $inv->purchaseOrder?->po_number,
                    'invoiced' => (float) $inv->total_amount,
                    'value_received' => $s['received_value'] ?? null,
                    'over_billed_by' => $s ? max(0, $s['variance']) : null,
                    'variance_pct' => $s['variance_pct'] ?? null,
                    'reasons' => $inv->matchingResults->filter(fn ($r) => !$r->qty_match || !$r->price_match)->pluck('notes')->filter()->values()->all(),
                    'due_date' => $inv->due_date?->toDateString(),
                ];
            })->all(),
        ];
    }

    private function tool_get_spend_summary(array $a, User $user): array
    {
        $this->need($user, 'view_reports');
        [$from, $to] = $this->period($a);
        $pos = $this->committedPos($user, $from, $to)->load('purchaseRequest:id,department_id');
        $departments = Department::where('organisation_id', $user->organisation_id)->pluck('name', 'id');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'committed_spend' => (float) $pos->sum('total_amount'),
            'purchase_orders' => $pos->count(),
            'by_department' => $pos->groupBy(fn ($po) => $departments[$po->purchaseRequest?->department_id] ?? 'Unassigned')
                ->map(fn ($g, $name) => ['department' => $name, 'amount' => (float) $g->sum('total_amount'), 'orders' => $g->count()])
                ->sortByDesc('amount')->values()->all(),
            'top_suppliers' => $pos->groupBy('vendor_id')
                ->map(fn ($g) => ['supplier' => $g->first()->vendor?->name, 'local' => (bool) $g->first()->vendor?->isLocalContent(), 'amount' => (float) $g->sum('total_amount'), 'orders' => $g->count()])
                ->sortByDesc('amount')->take(10)->values()->all(),
        ];
    }

    private function tool_get_local_content_report(array $a, User $user): array
    {
        $this->need($user, 'view_reports');
        [$from, $to] = $this->period($a);
        $pos = $this->committedPos($user, $from, $to);
        $total = (float) $pos->sum('total_amount');
        $local = (float) $pos->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount');
        $target = (float) ($user->organisation->settings['local_content_target_pct'] ?? 20);

        $split = fn ($set) => [
            'amount' => (float) $set->sum('total_amount'),
            'local_amount' => (float) $set->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount'),
        ];

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total_spend' => $total,
            'local_content_spend' => $local,
            'local_content_pct' => $total > 0 ? round($local / $total * 100, 1) : 0,
            'target_pct' => $target,
            'on_target' => $total > 0 && ($local / $total * 100) >= $target,
            'by_ownership' => collect(Vendor::OWNERSHIP_CATEGORIES)->map(function ($label, $key) use ($pos, $total) {
                $amt = (float) $pos->filter(fn ($po) => ($po->vendor?->ownership_category ?? 'local') === $key)->sum('total_amount');
                return ['category' => $label, 'amount' => $amt, 'pct' => $total > 0 ? round($amt / $total * 100, 1) : 0];
            })->values()->all(),
            'core' => $split($pos->filter(fn ($po) => ($po->vendor?->supplier_category ?? 'core') === 'core')),
            'non_core' => $split($pos->filter(fn ($po) => $po->vendor?->supplier_category === 'non_core')),
            'note' => 'Local content = spend with citizen-owned or citizen-empowered suppliers as recorded on each supplier profile.',
        ];
    }

    private function tool_search_vendors(array $a, User $user): array
    {
        $this->need($user, 'view_vendors');
        $limit = min(max((int) ($a['limit'] ?? 20), 1), 50);
        $q = Vendor::where('organisation_id', $user->organisation_id)->orderBy('name');
        if (!empty($a['query'])) {
            $q->where('name', 'like', '%' . $a['query'] . '%');
        }
        if (!empty($a['local_only'])) {
            $q->whereIn('ownership_category', ['citizen_owned', 'citizen_empowered']);
        }
        if (!empty($a['province'])) {
            $q->where('province', 'like', '%' . $a['province'] . '%');
        }
        $vendors = $q->limit($limit)->get();

        return ['count' => $vendors->count(), 'vendors' => $vendors->map(fn ($v) => [
            'name' => $v->name,
            'ownership' => $v->ownership_label,
            'citizen_ownership_pct' => $v->citizen_ownership_pct !== null ? (float) $v->citizen_ownership_pct : null,
            'supplier_category' => $v->supplier_category,
            'province' => $v->province,
            'approved' => (bool) $v->is_approved,
            'performance_score' => $v->performance_score !== null ? (float) $v->performance_score : null,
            'contact' => $v->contact_person,
            'email' => $v->email,
            'phone' => $v->phone,
            'pacra_number' => $v->pacra_number,
            'zppa_reg_number' => $v->zppa_reg_number,
            'ncc_grade' => $v->ncc_grade,
        ])->all()];
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    private function tool(string $name, string $title, string $description, array $props, array $required, array $annotations): array
    {
        $schema = ['type' => 'object', 'properties' => (object) $props, 'additionalProperties' => false];
        if ($required) {
            $schema['required'] = $required;
        }
        return ['name' => $name, 'title' => $title, 'description' => $description, 'inputSchema' => $schema, 'annotations' => ['title' => $title] + $annotations];
    }

    private function need(User $user, string $permission): void
    {
        if (!$user->can($permission)) {
            throw new ToolError("Your role does not allow this ({$permission}).");
        }
    }

    private function findPr(array $a, User $user): PurchaseRequest
    {
        $number = trim((string) ($a['pr_number'] ?? ''));
        return PurchaseRequest::where('organisation_id', $user->organisation_id)->where('pr_number', $number)->first()
            ?? throw new ToolError("No purchase request {$number} found.");
    }

    private function prSummary(PurchaseRequest $pr): array
    {
        return [
            'pr_number' => $pr->pr_number,
            'title' => $pr->title,
            'status' => $pr->status,
            'priority' => $pr->priority,
            'amount' => (float) $pr->total_estimated_amount,
            'department' => $pr->department?->name,
            'site' => $pr->site,
            'requested_by' => $pr->requester?->name,
            'waiting_on' => $pr->currentApprover?->name,
            'required_by' => $pr->required_by_date?->toDateString(),
            'created' => $pr->created_at?->toDateString(),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(array $a): array
    {
        try {
            $from = !empty($a['from']) ? Carbon::parse($a['from'])->startOfDay() : now()->startOfYear();
            $to = !empty($a['to']) ? Carbon::parse($a['to'])->endOfDay() : now()->endOfDay();
        } catch (\Throwable) {
            throw new ToolError('Dates must be in YYYY-MM-DD format.');
        }
        if ($from->gt($to)) {
            throw new ToolError('"from" must be on or before "to".');
        }
        return [$from, $to];
    }

    private function committedPos(User $user, Carbon $from, Carbon $to)
    {
        return PurchaseOrder::where('organisation_id', $user->organisation_id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->whereBetween('created_at', [$from, $to])
            ->with('vendor')
            ->get();
    }
}
