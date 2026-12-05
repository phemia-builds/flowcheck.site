<?php

namespace App\Http\Controllers\Web;

use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $org  = $user->organisation;
        $ytd  = now()->startOfYear()->toDateString();

        $pendingPrs = PurchaseRequest::where('organisation_id', $org->id)
            ->whereIn('status', ['submitted', 'under_review'])
            ->count();

        $totalSpend = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->where('created_at', '>=', $ytd)
            ->sum('total_amount');

        $openPos = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', ['sent', 'acknowledged', 'partially_received'])
            ->count();

        $pendingInvoices = Invoice::where('organisation_id', $org->id)
            ->whereIn('status', ['received', 'pending_matching', 'matched', 'discrepancy'])
            ->count();

        $prsByStatus = PurchaseRequest::where('organisation_id', $org->id)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->get();

        $spendByDepartment = Department::where('organisation_id', $org->id)
            ->get()
            ->map(function ($dept) use ($org, $ytd) {
                $spend = PurchaseOrder::where('organisation_id', $org->id)
                    ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
                    ->where('created_at', '>=', $ytd)
                    ->whereHas('purchaseRequest', fn($q) => $q->where('department_id', $dept->id))
                    ->sum('total_amount');
                return ['name' => $dept->name, 'spend' => $spend];
            })
            ->filter(fn($d) => $d['spend'] > 0)
            ->sortByDesc('spend')
            ->take(6)
            ->values();

        $expiringContracts = Contract::where('organisation_id', $org->id)
            ->whereIn('status', ['active', 'draft'])
            ->whereNotNull('end_date')
            ->where('end_date', '<=', now()->addDays(60))
            ->where('end_date', '>=', now())
            ->with('vendor')
            ->orderBy('end_date')
            ->take(5)
            ->get();

        $recentActivity = AuditLog::where('organisation_id', $org->id)
            ->with('user')
            ->latest()
            ->take(8)
            ->get();

        // SI 68 local content: share of committed spend placed with citizen-owned/-empowered suppliers.
        $ytdPos = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->where('created_at', '>=', $ytd)
            ->with('vendor:id,ownership_category')
            ->get(['id', 'vendor_id', 'total_amount']);
        $localSpend = $ytdPos->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount');
        $localContentPct = $totalSpend > 0 ? round($localSpend / $totalSpend * 100, 1) : 0;
        $localContentTarget = (float) ($org->settings['local_content_target_pct'] ?? 20);

        $onHold = Invoice::where('organisation_id', $org->id)->where('status', 'discrepancy');
        $onHoldCount = (clone $onHold)->count();
        $onHoldValue = (clone $onHold)->sum('total_amount');

        $myApprovals = PurchaseRequest::where('organisation_id', $org->id)
            ->where('current_approver_id', $user->id)
            ->whereIn('status', ['submitted', 'under_review'])
            ->with('requester', 'department')
            ->latest()
            ->take(5)
            ->get();

        return view('analytics.dashboard', compact(
            'localSpend',
            'localContentPct',
            'localContentTarget',
            'onHoldCount',
            'onHoldValue',
            'myApprovals',
            'pendingPrs',
            'totalSpend',
            'openPos',
            'pendingInvoices',
            'prsByStatus',
            'spendByDepartment',
            'expiringContracts',
            'recentActivity',
        ));
    }
}
