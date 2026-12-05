<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\StoreTenderRequest;
use App\Models\Boq;
use App\Models\Contract;
use App\Models\Tender;
use App\Models\TenderSubmission;
use App\Services\DocumentNumberGeneratorService;
use App\Traits\LogsToAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class TenderController extends Controller
{
    use LogsToAudit;

    public function __construct(private DocumentNumberGeneratorService $docService) {}

    public function index(): View
    {
        abort_if(!Auth::user()->can('view_tenders'), 403);
        $org = Auth::user()->organisation;

        $tenders = Tender::where('organisation_id', $org->id)
            ->withCount('submissions')
            ->with('boq', 'createdBy')
            ->latest()
            ->paginate(15);

        return view('tenders.index', compact('tenders'));
    }

    public function create(): View
    {
        abort_if(!Auth::user()->can('create_tenders'), 403);
        $org = Auth::user()->organisation;

        $boqs = Boq::where('organisation_id', $org->id)
            ->where('status', 'draft')
            ->get(['id', 'boq_number', 'project_name']);

        return view('tenders.create', compact('boqs'));
    }

    public function store(StoreTenderRequest $request): RedirectResponse
    {
        abort_if(!Auth::user()->can('create_tenders'), 403);
        $org = Auth::user()->organisation;

        $tender = Tender::create([
            'organisation_id'  => $org->id,
            'boq_id'           => $request->boq_id,
            'tender_number'    => $this->docService->generateTenderNumber($org),
            'title'            => $request->title,
            'type'             => $request->type,
            'publication_date' => $request->publication_date,
            'closing_date'     => $request->closing_date,
            'status'           => 'draft',
            'created_by'       => Auth::id(),
        ]);

        $this->logAudit('created', $tender, ['tender_number' => $tender->tender_number]);

        return redirect()->route('app.tenders.show', $tender)
            ->with('success', 'Tender ' . $tender->tender_number . ' created.');
    }

    public function show(Tender $tender): View
    {
        abort_if(!Auth::user()->can('view_tenders'), 403);
        abort_if($tender->organisation_id !== Auth::user()->organisation_id, 403);

        $tender->load('boq', 'submissions.vendor', 'createdBy');
        $vendors = \App\Models\Vendor::where('organisation_id', $tender->organisation_id)
            ->where('is_approved', true)->orderBy('name')->get(['id', 'name', 'ownership_category']);

        return view('tenders.show', compact('tender', 'vendors'));
    }

    public function publish(Tender $tender): RedirectResponse
    {
        abort_if(!Auth::user()->can('publish_tenders'), 403);
        abort_if($tender->organisation_id !== Auth::user()->organisation_id, 403);

        $tender->update(['status' => 'published']);
        $this->logAudit('published', $tender);

        return redirect()->back()->with('success', 'Tender published.');
    }

    public function close(Tender $tender): RedirectResponse
    {
        abort_if(!Auth::user()->can('close_tenders'), 403);
        abort_if($tender->organisation_id !== Auth::user()->organisation_id, 403);

        $tender->update(['status' => 'closed']);
        $this->logAudit('closed', $tender);

        return redirect()->back()->with('success', 'Tender closed.');
    }

    /**
     * Record a bid. Scores use the common 70/30 technical/financial weighting:
     * financial score = lowest bid / this bid x 100, recalculated for every
     * bid whenever a new one is added.
     */
    public function storeSubmission(\Illuminate\Http\Request $request, Tender $tender): RedirectResponse
    {
        abort_if(!Auth::user()->can('create_tenders'), 403);
        abort_if($tender->organisation_id !== Auth::user()->organisation_id, 403);
        abort_if(in_array($tender->status, ['awarded']), 422, 'This tender has already been awarded.');

        $data = $request->validate([
            'vendor_id'       => ['required', 'uuid', \Illuminate\Validation\Rule::exists('vendors', 'id')->where('organisation_id', $tender->organisation_id)],
            'bid_amount'      => ['required', 'numeric', 'min:0.01'],
            'technical_score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($tender, $data) {
            TenderSubmission::updateOrCreate(
                ['tender_id' => $tender->id, 'vendor_id' => $data['vendor_id']],
                $data + ['submitted_at' => now(), 'status' => 'submitted']
            );
            $this->rescore($tender);
        });

        $this->logAudit('bid_recorded', $tender, ['vendor_id' => $data['vendor_id'], 'bid' => $data['bid_amount']]);

        return back()->with('success', 'Bid recorded and scores recalculated.');
    }

    private function rescore(Tender $tender): void
    {
        $subs = $tender->submissions()->get();
        $lowest = (float) $subs->where('bid_amount', '>', 0)->min('bid_amount');
        foreach ($subs as $sub) {
            $financial = $lowest > 0 && $sub->bid_amount > 0 ? round($lowest / (float) $sub->bid_amount * 100, 2) : 0;
            $sub->update([
                'financial_score' => $financial,
                'total_score'     => round((float) $sub->technical_score * 0.7 + $financial * 0.3, 2),
            ]);
        }
    }

    public function award(Tender $tender, TenderSubmission $submission): RedirectResponse
    {
        abort_if(!Auth::user()->can('close_tenders'), 403);
        abort_if($tender->organisation_id !== Auth::user()->organisation_id, 403);
        abort_if($submission->tender_id !== $tender->id, 404);
        abort_if($tender->status === 'awarded', 422, 'This tender has already been awarded.');

        $contract = DB::transaction(function () use ($tender, $submission) {
            $org = Auth::user()->organisation;
            $tender->submissions()->where('id', '!=', $submission->id)->update(['status' => 'unsuccessful', 'is_awarded' => false]);
            $submission->update(['status' => 'awarded', 'is_awarded' => true]);
            $tender->update(['status' => 'awarded']);
            $tender->boq?->update(['status' => 'awarded']);

            return Contract::create([
                'organisation_id' => $org->id,
                'vendor_id'       => $submission->vendor_id,
                'contract_number' => $this->docService->generateContractNumber($org),
                'title'           => 'Contract for ' . $tender->title,
                'type'            => 'fixed_price',
                'start_date'      => now(),
                'end_date'        => now()->addYear(),
                'value'           => $submission->bid_amount,
                'status'          => 'active',
                'created_by'      => Auth::id(),
            ]);
        });

        $this->logAudit('awarded', $tender, ['submission_id' => $submission->id, 'contract' => $contract->contract_number]);

        return redirect()->route('app.contracts.show', $contract)->with('success', 'Tender awarded. Contract ' . $contract->contract_number . ' created.');
    }
}
