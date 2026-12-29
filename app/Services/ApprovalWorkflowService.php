<?php

namespace App\Services;

use App\Models\ApprovalLog;
use App\Models\ApprovalWorkflow;
use App\Models\BudgetLine;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\PurchaseRequestApproved;
use App\Notifications\PurchaseRequestReadyForProcurement;
use App\Notifications\PurchaseRequestRejected;
use App\Notifications\PurchaseRequestSubmitted;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Routes purchase requests through the organisation's approval chain.
 *
 * `approval_step` is the zero-based index of the step currently awaiting a
 * decision. Workflows are matched by department (specific beats global) and
 * amount band.
 */
class ApprovalWorkflowService
{
    public function getApplicableWorkflow(PurchaseRequest $pr): ?ApprovalWorkflow
    {
        $amount = (float) $pr->total_estimated_amount;

        return ApprovalWorkflow::where('organisation_id', $pr->organisation_id)
            ->where(fn ($q) => $q->whereNull('department_id')->orWhere('department_id', $pr->department_id))
            ->where(fn ($q) => $q->whereNull('min_amount')->orWhere('min_amount', '<=', $amount))
            ->where(fn ($q) => $q->whereNull('max_amount')->orWhere('max_amount', '>=', $amount))
            ->orderByRaw('department_id IS NULL') // department-specific workflows first
            ->first();
    }

    /** Resolve the approver for a given step index, or null if the chain is finished. */
    public function approverForStep(PurchaseRequest $pr, int $stepIndex): ?User
    {
        $workflow = $this->getApplicableWorkflow($pr);
        $steps = array_values($workflow?->steps ?? []);

        if (!isset($steps[$stepIndex])) {
            return null;
        }

        $step = $steps[$stepIndex];

        // "Department head" means the head of the requester's own department.
        if (empty($step['user_id']) && ($step['role'] ?? null) === 'department_head') {
            $headId = $pr->department?->manager_id;

            return $headId
                ? User::where('organisation_id', $pr->organisation_id)->where('is_active', true)->find($headId)
                : null;
        }

        if (!empty($step['user_id'])) {
            $user = User::where('organisation_id', $pr->organisation_id)
                ->where('is_active', true)
                ->find($step['user_id']);
            if ($user) {
                return $user;
            }
        }

        if (!empty($step['role'])) {
            return User::where('organisation_id', $pr->organisation_id)
                ->where('is_active', true)
                ->role($step['role'])
                ->first();
        }

        return null;
    }

    /** Kept for API compatibility: approver for the current step. */
    public function getNextApprover(PurchaseRequest $pr): ?User
    {
        return $this->approverForStep($pr, (int) $pr->approval_step);
    }

    public function totalSteps(PurchaseRequest $pr): int
    {
        return count($this->getApplicableWorkflow($pr)?->steps ?? []);
    }

    /** The workflow step currently awaiting a decision, or null. */
    public function currentStep(PurchaseRequest $pr): ?array
    {
        return array_values($this->getApplicableWorkflow($pr)?->steps ?? [])[(int) $pr->approval_step] ?? null;
    }

    public function isBudgetStep(PurchaseRequest $pr): bool
    {
        return $pr->status === 'under_review' && ($this->currentStep($pr)['type'] ?? null) === 'budget';
    }

    /** Budget lines Finance can charge this request to. */
    public function budgetLinesFor(PurchaseRequest $pr)
    {
        return BudgetLine::where('organisation_id', $pr->organisation_id)
            ->where('department_id', $pr->department_id)
            ->where('fiscal_year', (string) now()->year)
            ->orderBy('category')
            ->get();
    }

    /**
     * Start the chain. Returns the first approver, or null when no workflow
     * applies (the request is then approved directly). A step with nobody to
     * act on it stops the request; it is never skipped.
     */
    public function start(PurchaseRequest $pr): ?User
    {
        $pr->approval_step = 0;

        if ($this->totalSteps($pr) === 0) {
            $pr->update(['status' => 'approved', 'approval_step' => 0, 'current_approver_id' => null]);
            $this->commitBudget($pr);
            $this->notifyProcurement($pr);

            return null;
        }

        $approver = $this->approverForStep($pr, 0) ?? $this->noApprover($pr, 0);
        $pr->update(['status' => 'under_review', 'approval_step' => 0, 'current_approver_id' => $approver->id]);

        return $approver;
    }

    /**
     * Advance after the current approver signs off. Returns the next
     * approver, or null when the request is fully approved.
     */
    public function moveToNextStep(PurchaseRequest $pr): ?User
    {
        $next = (int) $pr->approval_step + 1;

        if ($next >= $this->totalSteps($pr)) {
            $pr->update(['status' => 'approved', 'current_approver_id' => null]);

            return null;
        }

        $approver = $this->approverForStep($pr, $next) ?? $this->noApprover($pr, $next);
        $pr->update(['approval_step' => $next, 'current_approver_id' => $approver->id]);

        return $approver;
    }

    private function noApprover(PurchaseRequest $pr, int $stepIndex): never
    {
        $step = array_values($this->getApplicableWorkflow($pr)->steps)[$stepIndex];
        $who = ucwords(str_replace('_', ' ', $step['role'] ?? 'the chosen user'));

        throw ValidationException::withMessages([
            'approval' => 'Nobody can act on step ' . ($stepIndex + 1) . " ({$who}). Ask your administrator to set the department head or give a user that role.",
        ]);
    }

    public function logApproval(PurchaseRequest $pr, User $approver, string $action, ?string $comments = null): ApprovalLog
    {
        return ApprovalLog::create([
            'purchase_request_id' => $pr->id,
            'step_number' => (int) $pr->approval_step + 1,
            'approver_id' => $approver->id,
            'action' => $action,
            'comments' => $comments,
            'timestamp' => now(),
        ]);
    }

    /**
     * Record an approval by the current approver, reserve budget if this is
     * the budget step, advance the chain and notify the next person. Returns
     * the next approver, or null when the request is now fully approved.
     */
    public function approve(PurchaseRequest $pr, User $approver, ?string $comments = null, ?string $budgetLineId = null): ?User
    {
        $next = DB::transaction(function () use ($pr, $approver, $comments, $budgetLineId) {
            if ($this->isBudgetStep($pr)) {
                $this->reserveBudget($pr, $budgetLineId);
            }
            $this->logApproval($pr, $approver, 'approved', $comments);
            $next = $this->moveToNextStep($pr);
            if (!$next && !$pr->budget_line_id) {
                $this->commitBudget($pr);
            }

            return $next;
        });

        if ($next) {
            Notifier::send($next, new PurchaseRequestSubmitted($pr));
        } else {
            Notifier::send($pr->requester, new PurchaseRequestApproved($pr));
            $this->notifyProcurement($pr);
        }

        return $next;
    }

    public function reject(PurchaseRequest $pr, User $approver, ?string $comments = null): void
    {
        DB::transaction(function () use ($pr, $approver, $comments) {
            $this->logApproval($pr, $approver, 'rejected', $comments);
            $this->releaseBudget($pr);
            $pr->update(['status' => 'rejected', 'current_approver_id' => null]);
        });
        Notifier::send($pr->requester, new PurchaseRequestRejected($pr, $comments));
    }

    private function reserveBudget(PurchaseRequest $pr, ?string $budgetLineId): void
    {
        $line = $budgetLineId
            ? BudgetLine::where('organisation_id', $pr->organisation_id)
                ->where('department_id', $pr->department_id)
                ->where('fiscal_year', (string) now()->year)
                ->lockForUpdate()
                ->find($budgetLineId)
            : null;

        if (!$line) {
            throw ValidationException::withMessages([
                'budget_line_id' => 'Choose a budget line for this department before approving.',
            ]);
        }

        $available = (float) $line->allocated_amount - (float) $line->committed_amount - (float) $line->spent_amount;
        if ((float) $pr->total_estimated_amount > $available) {
            throw ValidationException::withMessages([
                'budget_line_id' => sprintf('Not enough budget: ZMW %s is available on "%s".', number_format(max($available, 0), 2), $line->category),
            ]);
        }

        $line->increment('committed_amount', $pr->total_estimated_amount);
        $pr->update(['budget_line_id' => $line->id]);
    }

    private function releaseBudget(PurchaseRequest $pr): void
    {
        if (!$pr->budget_line_id) {
            return;
        }

        BudgetLine::where('id', $pr->budget_line_id)->decrement('committed_amount', $pr->total_estimated_amount);
        $pr->update(['budget_line_id' => null]);
    }

    /** Tell Procurement a request is theirs now (admins if there is no procurement user). */
    private function notifyProcurement(PurchaseRequest $pr): void
    {
        $users = fn (array $roles) => User::where('organisation_id', $pr->organisation_id)
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->get();

        $to = $users(['procurement_manager', 'procurement_officer']);
        if ($to->isEmpty()) {
            $to = $users(['org_admin']);
        }

        Notifier::send($to, new PurchaseRequestReadyForProcurement($pr));
    }

    /**
     * Every stage of a request, for the progress tracker.
     *
     * @return array<int, array{label: string, who: ?string, state: string}>
     *         state: done | current | upcoming | rejected
     */
    public function stages(PurchaseRequest $pr): array
    {
        $status = $pr->status;
        $finished = in_array($status, ['approved', 'converted_to_po'], true);
        $stages = [[
            'label' => 'Request raised',
            'who'   => $pr->requester?->name,
            'state' => $status === 'draft' ? 'current' : 'done',
        ]];

        $logs = $pr->approvalLogs->keyBy('step_number');
        foreach (array_values($this->getApplicableWorkflow($pr)?->steps ?? []) as $i => $step) {
            $log = $logs->get($i + 1);
            $state = match (true) {
                $log?->action === 'rejected' => 'rejected',
                $log !== null || $finished => 'done',
                $status === 'under_review' && (int) $pr->approval_step === $i => 'current',
                default => 'upcoming',
            };
            $role = empty($step['user_id']) ? ucwords(str_replace('_', ' ', $step['role'] ?? '')) : '';
            $stages[] = [
                'label' => ($step['type'] ?? null) === 'budget' ? 'Budget allocation' : ($role ? "{$role} approval" : 'Approval'),
                'who'   => $log?->approver?->name ?? $this->approverForStep($pr, $i)?->name,
                'state' => $state,
            ];
        }

        $stages[] = [
            'label' => 'Procurement',
            'who'   => null,
            'state' => $status === 'converted_to_po' ? 'done' : ($status === 'approved' ? 'current' : 'upcoming'),
        ];

        return $stages;
    }

    /** Reserve the approved amount against the department's budget for this year. */
    public function commitBudget(PurchaseRequest $pr): void
    {
        if (!$pr->department_id) {
            return;
        }

        $line = BudgetLine::where('organisation_id', $pr->organisation_id)
            ->where('department_id', $pr->department_id)
            ->where('fiscal_year', (string) now()->year)
            ->orderByDesc('allocated_amount')
            ->first();

        $line?->increment('committed_amount', $pr->total_estimated_amount);
    }
}
