<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Web\Controller;
use App\Models\AuditLog;
use App\Models\BudgetLine;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Exports\SpendByDepartmentExport;
use App\Exports\PurchaseRequestStatusExport;
use App\Exports\InvoiceAgingExport;
use App\Exports\VendorPerformanceExport;
use App\Exports\AuditTrailExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    private function org()
    {
        return Auth::user()->organisation;
    }

    public function index()
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        return view('reports.index');
    }

    public function spendByDepartment(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $rows = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()])
            ->with('purchaseRequest.department')
            ->get()
            ->groupBy(fn($po) => $po->purchaseRequest?->department?->name ?? 'Unassigned')
            ->map(fn($pos, $dept) => [
                'department' => $dept,
                'total'      => $pos->sum('total_amount'),
                'count'      => $pos->count(),
            ])
            ->sortByDesc('total')
            ->values();

        if ($request->has('export')) {
            return Excel::download(new SpendByDepartmentExport($org->id, $from, $to), 'spend-by-department.xlsx');
        }

        return view('reports.spend-by-department', compact('rows', 'from', 'to'));
    }

    public function prStatus(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $rows = PurchaseRequest::where('organisation_id', $org->id)
            ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()])
            ->with(['department', 'requester'])
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        $summary = PurchaseRequest::where('organisation_id', $org->id)
            ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()])
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        if ($request->has('export')) {
            return Excel::download(new PurchaseRequestStatusExport($org->id, $from, $to), 'pr-status.xlsx');
        }

        return view('reports.pr-status', compact('rows', 'summary', 'from', 'to'));
    }

    public function invoiceAging(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $invoices = Invoice::where('organisation_id', $org->id)
            ->whereNotIn('status', ['paid', 'void'])
            ->with('vendor')
            ->get()
            ->map(function ($inv) {
                $due = $inv->due_date ? now()->diffInDays($inv->due_date, false) : null;
                $inv->days_overdue = $due !== null && $due < 0 ? abs($due) : 0;
                $inv->aging_bucket = match (true) {
                    $due === null       => 'No Due Date',
                    $due >= 0           => 'Current',
                    $due >= -30         => '1-30 Days',
                    $due >= -60         => '31-60 Days',
                    $due >= -90         => '61-90 Days',
                    default             => '90+ Days',
                };
                return $inv;
            });

        $buckets = $invoices->groupBy('aging_bucket')
            ->map(fn($g) => ['count' => $g->count(), 'total' => $g->sum('total_amount')]);

        if ($request->has('export')) {
            return Excel::download(new InvoiceAgingExport($org->id), 'invoice-aging.xlsx');
        }

        return view('reports.invoice-aging', compact('invoices', 'buckets'));
    }

    public function vendorPerformance(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $vendors = Vendor::where('organisation_id', $org->id)
            ->withCount(['purchaseOrders as po_count' => function ($q) use ($org, $from, $to) {
                $q->where('organisation_id', $org->id)->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()]);
            }])
            ->withSum(['purchaseOrders as total_spend' => function ($q) use ($org, $from, $to) {
                $q->where('organisation_id', $org->id)
                  ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
                  ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()]);
            }], 'total_amount')
            ->orderByDesc('total_spend')
            ->paginate(25)
            ->withQueryString();

        if ($request->has('export')) {
            return Excel::download(new VendorPerformanceExport($org->id, $from, $to), 'vendor-performance.xlsx');
        }

        return view('reports.vendor-performance', compact('vendors', 'from', 'to'));
    }

    public function auditTrail(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $from     = $request->input('from', now()->subDays(30)->toDateString());
        $to       = $request->input('to', now()->toDateString());
        $model    = $request->input('model');
        $userId   = $request->input('user_id');

        $query = AuditLog::where('organisation_id', $org->id)
            ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()])
            ->with('user')
            ->orderByDesc('created_at');

        if ($model) $query->where('model_type', $model);
        if ($userId) $query->where('user_id', $userId);

        $logs = $query->paginate(50)->withQueryString();

        $modelTypes = AuditLog::where('organisation_id', $org->id)
            ->distinct()->pluck('model_type');

        $users = \App\Models\User::where('organisation_id', $org->id)->get();

        if ($request->has('export')) {
            return Excel::download(new AuditTrailExport($org->id, $from, $to, $model, $userId), 'audit-trail.xlsx');
        }

        return view('reports.audit-trail', compact('logs', 'modelTypes', 'users', 'from', 'to', 'model', 'userId'));
    }

    public function budgetUtilisation(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();

        $fiscalYear = $request->input('fiscal_year', now()->year);

        $budgets = BudgetLine::where('organisation_id', $org->id)
            ->where('fiscal_year', $fiscalYear)
            ->with('department')
            ->get()
            ->map(function ($b) {
                $b->total_amount = (float) $b->allocated_amount;
                $used = (float) $b->spent_amount + (float) $b->committed_amount;
                $b->utilisation_pct = $b->total_amount > 0 ? round($used / $b->total_amount * 100, 1) : 0;
                return $b;
            })
            ->sortByDesc('utilisation_pct');

        $years = BudgetLine::where('organisation_id', $org->id)
            ->distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year');

        return view('reports.budget-utilisation', compact('budgets', 'years', 'fiscalYear'));
    }

    /**
     * SI 68 of 2025 local content: share of committed spend placed with
     * citizen-owned / citizen-empowered suppliers, split core vs non-core.
     */
    public function localContent(Request $request)
    {
        abort_if(!Auth::user()->can('view_reports'), 403);
        $org = $this->org();
        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());
        $target = \App\Support\LocalContent::target($org, \Carbon\Carbon::parse($to));

        $pos = PurchaseOrder::where('organisation_id', $org->id)
            ->whereIn('status', PurchaseOrder::COMMITTED_STATUSES)
            ->whereBetween('created_at', [$from, \Carbon\Carbon::parse($to)->endOfDay()])
            ->with('vendor')
            ->get();

        $total = (float) $pos->sum('total_amount');
        $byCategory = collect(Vendor::OWNERSHIP_CATEGORIES)->map(function ($label, $key) use ($pos, $total) {
            $amount = (float) $pos->filter(fn ($po) => ($po->vendor?->ownership_category ?? 'local') === $key)->sum('total_amount');
            return ['key' => $key, 'label' => $label, 'amount' => $amount, 'pct' => $total > 0 ? round($amount / $total * 100, 1) : 0];
        })->values();

        $local = (float) $pos->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount');
        $split = collect(['core' => 'Core mining goods & services', 'non_core' => 'Non-core (catering, security, haulage…)'])
            ->map(function ($label, $key) use ($pos) {
                $set = $pos->filter(fn ($po) => ($po->vendor?->supplier_category ?? 'core') === $key);
                $amt = (float) $set->sum('total_amount');
                $loc = (float) $set->filter(fn ($po) => $po->vendor?->isLocalContent())->sum('total_amount');
                return ['label' => $label, 'amount' => $amt, 'local' => $loc, 'pct' => $amt > 0 ? round($loc / $amt * 100, 1) : 0];
            });

        $vendors = $pos->groupBy('vendor_id')->map(fn ($g) => [
            'vendor' => $g->first()->vendor,
            'count'  => $g->count(),
            'amount' => (float) $g->sum('total_amount'),
        ])->sortByDesc('amount')->values();

        // Records an auditor would question.
        $attention = $vendors->map(function ($v) {
            $vendor = $v['vendor'];
            $issues = array_filter([
                $vendor && !$vendor->pacra_number ? 'no PACRA number' : null,
                $vendor?->isLocalContent() && !$vendor->citizen_ownership_pct ? 'citizen ownership % not recorded' : null,
                $vendor?->supplier_category === 'non_core' && !$vendor->isLocalContent() ? 'non-core work is reserved for local companies' : null,
            ]);

            return $issues ? ['vendor' => $vendor, 'issues' => implode('; ', $issues)] : null;
        })->filter()->values();

        if ($request->has('export')) {
            $rows = $vendors->map(fn ($v) => [
                $v['vendor']?->name, $v['vendor']?->pacra_number, $v['vendor']?->ownership_label, $v['vendor']?->citizen_ownership_pct,
                $v['vendor']?->supplier_category, $v['count'], $v['amount'],
            ]);
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Supplier', 'PACRA number', 'Ownership', 'Citizen %', 'Category', 'POs', 'Amount (ZMW)']);
                foreach ($rows as $r) { fputcsv($out, $r); }
                fclose($out);
            }, 'local-content-' . $from . '-to-' . $to . '.csv', ['Content-Type' => 'text/csv']);
        }

        $pct = $total > 0 ? round($local / $total * 100, 1) : 0;

        return view('reports.local-content', compact('from', 'to', 'total', 'local', 'pct', 'target', 'byCategory', 'split', 'vendors', 'attention'));
    }
}
