<?php

namespace App\Services;

use App\Models\ApprovalLog;
use App\Models\ApprovalWorkflow;
use App\Models\BudgetLine;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Notifications\PurchaseRequestApproved;
use App\Notifications\PurchaseRequestRejected;
use App\Notifications\PurchaseRequestSubmitted;
use App\Support\Notifier;
use Illuminate\Support\Facades\DB;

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

    /**
     * Start the chain. Returns the first approver, or null when no workflow
     * applies (the request is then approved directly).
     */
    public function start(PurchaseRequest $pr): ?User
    {
        $pr->approval_step = 0;
        $approver = $this->approverForStep($pr, 0);

        if ($approver) {
            $pr->update(['status' => 'under_review', 'approval_step' => 0, 'current_approver_id' => $approver->id]);
        } else {
            $pr->update(['status' => 'approved', 'approval_step' => 0, 'current_approver_id' => null]);
        }

        return $approver;
    }

    /**
     * Advance after the current approver signs off. Returns the next
     * approver, or null when the request is fully approved.
     */
    public function moveToNextStep(PurchaseRequest $pr): ?User
    {
        $next = (int) $pr->approval_step + 1;
        $approver = $this->approverForStep($pr, $next);

        if ($approver) {
            $pr->update(['approval_step' => $next, 'current_approver_id' => $approver->id]);
        } else {
            $pr->update(['status' => 'approved', 'current_approver_id' => null]);
        }

        return $approver;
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
     * Record an approval by the current approver, advance the chain, commit
     * budget on final approval and notify the next person. Returns the next
     * approver, or null when the request is now fully approved.
     */
    public function approve(PurchaseRequest $pr, User $approver, ?string $comments = null): ?User
    {
        $next = DB::transaction(function () use ($pr, $approver, $comments) {
            $this->logApproval($pr, $approver, 'approved', $comments);
            $next = $this->moveToNextStep($pr);
            if (!$next) {
                $this->commitBudget($pr);
            }
            return $next;
        });

        if ($next) {
            Notifier::send($next, new PurchaseRequestSubmitted($pr));
        } else {
            Notifier::send($pr->requester, new PurchaseRequestApproved($pr));
        }

        return $next;
    }

    public function reject(PurchaseRequest $pr, User $approver, ?string $comments = null): void
    {
        $this->logApproval($pr, $approver, 'rejected', $comments);
        $pr->update(['status' => 'rejected', 'current_approver_id' => null]);
        Notifier::send($pr->requester, new PurchaseRequestRejected($pr, $comments));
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
