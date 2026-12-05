<?php

namespace Database\Seeders;

use App\Models\ApprovalLog;
use App\Models\ApprovalWorkflow;
use App\Models\AuditLog;
use App\Models\Boq;
use App\Models\BoqItem;
use App\Models\BudgetLine;
use App\Models\Contract;
use App\Models\Department;
use App\Models\GoodsReceiptNote;
use App\Models\GrnItem;
use App\Models\Invoice;
use App\Models\Organisation;
use App\Models\Plan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Rfq;
use App\Models\Tender;
use App\Models\TenderSubmission;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorQuote;
use App\Services\DocumentNumberGeneratorService;
use App\Services\ThreeWayMatchingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pitch/demo dataset: a fictional Zambian copper mining group with
 * processing, fleet/logistics and construction activity. Every record is
 * invented; names of towns are real so the story feels local.
 *
 * Logins (password: "password"):
 *   admin@mwambacopper.demo    Org admin
 *   buyer@mwambacopper.demo    Procurement officer
 *   manager@mwambacopper.demo  Procurement manager (approver step 2)
 *   engineer@mwambacopper.demo Department head (approver step 1)
 *   finance@mwambacopper.demo  Finance officer
 *   cfo@mwambacopper.demo      CFO (approver step 3, invoice approval)
 *
 * Re-runnable: removes the demo organisation first.
 */
class DemoDataSeeder extends Seeder
{
    private Organisation $org;
    private DocumentNumberGeneratorService $docs;
    private array $users = [];
    private array $depts = [];
    private array $vendors = [];

    public function run(): void
    {
        $this->docs = app(DocumentNumberGeneratorService::class);

        Organisation::withTrashed()->where('slug', 'mwamba-copper')->get()->each(fn ($o) => $this->purge($o->id));

        DB::transaction(function () {
            $this->organisation();
            $this->people();
            $this->departmentsAndBudgets();
            $this->workflows();
            $this->suppliers();
            $this->scenarios();
            $this->construction();
            $this->contracts();
            $this->syncBudgetSpend();
        });
    }

    /** Remove a previous demo organisation and everything under it. */
    private function purge(string $orgId): void
    {
        $ids = fn (string $table) => DB::table($table)->where('organisation_id', $orgId)->pluck('id');
        $users = $ids('users');
        $prs = $ids('purchase_requests');
        $pos = $ids('purchase_orders');
        $grns = $ids('goods_receipt_notes');
        $invoices = $ids('invoices');
        $rfqs = $ids('rfqs');
        $tenders = $ids('tenders');
        $boqs = $ids('boqs');

        DB::table('invoice_matching_results')->whereIn('invoice_id', $invoices)->delete();
        DB::table('invoices')->whereIn('id', $invoices)->delete();
        DB::table('grn_items')->whereIn('grn_id', $grns)->delete();
        DB::table('goods_receipt_notes')->whereIn('id', $grns)->delete();
        DB::table('purchase_order_items')->whereIn('purchase_order_id', $pos)->delete();
        DB::table('purchase_orders')->whereIn('id', $pos)->delete();
        DB::table('vendor_quotes')->whereIn('rfq_id', $rfqs)->delete();
        DB::table('rfq_vendors')->whereIn('rfq_id', $rfqs)->delete();
        DB::table('rfqs')->whereIn('id', $rfqs)->delete();
        DB::table('approval_logs')->whereIn('purchase_request_id', $prs)->delete();
        DB::table('purchase_request_items')->whereIn('purchase_request_id', $prs)->delete();
        DB::table('purchase_requests')->whereIn('id', $prs)->delete();
        DB::table('tender_submissions')->whereIn('tender_id', $tenders)->delete();
        DB::table('tenders')->whereIn('id', $tenders)->delete();
        DB::table('boq_items')->whereIn('boq_id', $boqs)->delete();
        DB::table('boqs')->whereIn('id', $boqs)->delete();
        foreach (['contracts', 'audit_logs', 'budget_lines', 'approval_workflows', 'vendors', 'document_sequences'] as $t) {
            DB::table($t)->where('organisation_id', $orgId)->delete();
        }
        DB::table('departments')->where('organisation_id', $orgId)->delete();
        DB::table('notifications')->whereIn('notifiable_id', $users)->delete();
        DB::table('personal_access_tokens')->whereIn('tokenable_id', $users)->delete();
        DB::table('model_has_roles')->whereIn('model_id', $users)->delete();
        DB::table('users')->whereIn('id', $users)->delete();
        DB::table('organisations')->where('id', $orgId)->delete();
    }

    private function organisation(): void
    {
        $plan = Plan::where('name', 'Enterprise')->first() ?? Plan::first();
        $this->org = Organisation::create([
            'name'     => 'Mwamba Copper Mining Ltd',
            'slug'     => 'mwamba-copper',
            'plan_id'  => $plan->id,
            'industry' => 'mining',
            'country'  => 'ZM',
            'currency' => 'ZMW',
            'settings' => [
                'mfa_enforcement'          => false,
                'si68_compliance'          => true,
                'local_content_target_pct' => 20,
                'local_preference_margin'  => 15,
                'match_tolerance_pct'      => 2,
                'fiscal_year_start'        => 1,
                'sites'                    => ['Kalumbila Pit 2', 'Kitwe Concentrator', 'Solwezi Fleet Workshop', 'Lusaka Head Office'],
            ],
        ]);
    }

    private function people(): void
    {
        $people = [
            'admin'    => ['Natasha Mwale', 'org_admin'],
            'buyer'    => ['Chileshe Banda', 'procurement_officer'],
            'manager'  => ['Mutale Kapambwe', 'procurement_manager'],
            'engineer' => ['Joseph Tembo', 'department_head'],
            'finance'  => ['Bupe Musonda', 'finance_officer'],
            'cfo'      => ['Mwiza Phiri', 'cfo'],
        ];
        foreach ($people as $key => [$name, $role]) {
            $u = User::create([
                'organisation_id'   => $this->org->id,
                'name'              => $name,
                'email'             => "{$key}@mwambacopper.demo",
                'password'          => bcrypt('password'),
                'phone'             => '+26097' . random_int(1000000, 9999999),
                'email_verified_at' => now(),
                'is_active'         => true,
            ]);
            $u->assignRole($role);
            $this->users[$key] = $u;
        }
    }

    private function departmentsAndBudgets(): void
    {
        $year = (string) now()->year;
        $list = [
            'mining'     => ['Mining Operations', 45_000_000],
            'processing' => ['Processing Plant', 38_000_000],
            'engineering'=> ['Engineering & Maintenance', 26_000_000],
            'logistics'  => ['Logistics & Fleet', 30_000_000],
            'sheq'       => ['Safety, Health & Environment', 6_500_000],
            'projects'   => ['Capital Projects', 55_000_000],
            'admin'      => ['Administration & Camp', 9_000_000],
        ];
        foreach ($list as $key => [$name, $budget]) {
            $d = Department::create([
                'organisation_id'  => $this->org->id,
                'name'             => $name,
                'budget_allocated' => $budget,
                'budget_used'      => 0,
                'manager_id'       => $this->users['engineer']->id,
            ]);
            BudgetLine::create([
                'organisation_id'  => $this->org->id,
                'department_id'    => $d->id,
                'fiscal_year'      => $year,
                'category'         => 'Operating',
                'allocated_amount' => $budget,
                'committed_amount' => 0,
                'spent_amount'     => 0,
            ]);
            $this->depts[$key] = $d;
        }
    }

    private function workflows(): void
    {
        $step = fn ($n, $role, $userKey) => ['step' => $n, 'approver_type' => 'role', 'role' => $role, 'user_id' => $this->users[$userKey]->id];

        ApprovalWorkflow::create([
            'organisation_id' => $this->org->id, 'name' => 'Routine purchases (under ZMW 50,000)',
            'min_amount' => 0, 'max_amount' => 49_999.99,
            'steps' => [$step(1, 'department_head', 'engineer')],
        ]);
        ApprovalWorkflow::create([
            'organisation_id' => $this->org->id, 'name' => 'Standard (ZMW 50,000 – 500,000)',
            'min_amount' => 50_000, 'max_amount' => 499_999.99,
            'steps' => [$step(1, 'department_head', 'engineer'), $step(2, 'procurement_manager', 'manager')],
        ]);
        ApprovalWorkflow::create([
            'organisation_id' => $this->org->id, 'name' => 'High value (ZMW 500,000 and above)',
            'min_amount' => 500_000, 'max_amount' => null,
            'steps' => [$step(1, 'department_head', 'engineer'), $step(2, 'procurement_manager', 'manager'), $step(3, 'cfo', 'cfo')],
        ]);
    }

    private function suppliers(): void
    {
        $rows = [
            // key, name, contact, province, ownership, citizen%, category, terms, ncc
            ['grinding', 'Kafue Forge & Engineering Ltd', 'Mulenga Chisanga', 'Copperbelt', 'citizen_owned', 100, 'core', 'Net 30', null],
            ['grinding_f', 'Transvaal Grinding Media (Pty) Ltd', 'Pieter Botha', 'Outside Zambia', 'foreign', 0, 'core', 'Net 45', null],
            ['grinding_e', 'Chingola Mill Supplies Ltd', 'Esther Kunda', 'Copperbelt', 'citizen_empowered', 35, 'core', 'Net 30', null],
            ['tyres', 'Global OTR Tyre Distributors FZE', 'Rahul Mehta', 'Outside Zambia', 'foreign', 0, 'core', 'Net 60', null],
            ['fuel', 'Lunsemfwa Petroleum Ltd', 'Chanda Mumba', 'Central', 'citizen_owned', 100, 'core', 'Net 14', null],
            ['security', 'Mongu Guard Services Ltd', 'Inonge Lubasi', 'Western', 'citizen_owned', 100, 'non_core', 'Net 30', null],
            ['catering', 'Mukuba Camp Catering Ltd', 'Precious Ng\'andu', 'North-Western', 'citizen_owned', 80, 'non_core', 'Net 30', null],
            ['haulage', 'Copperbelt Haulage & Logistics Ltd', 'Kelvin Sakala', 'Copperbelt', 'citizen_empowered', 40, 'non_core', 'Net 30', null],
            ['haulage_f', 'Trans-Africa Freight Corridors Ltd', 'Amina Hassan', 'Outside Zambia', 'foreign', 0, 'non_core', 'Net 30', null],
            ['haulage_2', 'Kapiri Bulk Transporters Ltd', 'Moses Daka', 'Central', 'citizen_owned', 100, 'non_core', 'Net 30', null],
            ['conveyor', 'Luanshya Conveyor Services Ltd', 'Brian Chola', 'Copperbelt', 'citizen_empowered', 30, 'core', 'Net 30', null],
            ['ppe', 'Safeguard PPE Zambia Ltd', 'Grace Mweemba', 'Lusaka', 'local', 10, 'non_core', 'Net 30', null],
            ['civil', 'Solwezi Civil Works Ltd', 'Patrick Kaunda', 'North-Western', 'citizen_owned', 100, 'core', 'Net 30', '3A'],
            ['civil_2', 'Zambezi Earthmoving & Construction Ltd', 'Thandiwe Hamoonga', 'Southern', 'citizen_empowered', 45, 'core', 'Net 30', '2A'],
            ['civil_f', 'Great Lakes Infrastructure Group Ltd', 'Wei Zhang', 'Lusaka', 'foreign', 0, 'core', 'Net 45', '1A'],
            ['explosives', 'Kansenshi Blasting Services Ltd', 'Andrew Siame', 'North-Western', 'local', 15, 'core', 'Net 30', null],
        ];
        foreach ($rows as $i => [$key, $name, $contact, $province, $own, $pct, $cat, $terms, $ncc]) {
            $slug = strtolower(preg_replace('/[^a-z]+/i', '', explode(' ', $name)[0]));
            $this->vendors[$key] = Vendor::create([
                'organisation_id'       => $this->org->id,
                'name'                  => $name,
                'contact_person'        => $contact,
                'email'                 => "sales@{$slug}.demo",
                'phone'                 => '+26096' . str_pad((string) (1000000 + $i * 7919), 7, '0'),
                'address'               => $province === 'Outside Zambia' ? 'Regional office' : "{$province} Province, Zambia",
                'province'              => $province,
                'tax_pin'               => $province === 'Outside Zambia' ? null : (string) (1000000000 + $i * 104729),
                'pacra_number'          => $province === 'Outside Zambia' ? null : '1200' . str_pad((string) ($i * 3571), 8, '0', STR_PAD_LEFT),
                'zppa_reg_number'       => $province === 'Outside Zambia' ? null : 'ZPPA-' . (2023 + $i % 3) . '-' . str_pad((string) (100 + $i * 37), 5, '0', STR_PAD_LEFT),
                'ncc_grade'             => $ncc,
                'ownership_category'    => $own,
                'citizen_ownership_pct' => $pct,
                'supplier_category'     => $cat,
                'payment_terms'         => $terms,
                'is_approved'           => true,
                'performance_score'     => [3.8, 4.1, 4.4, 4.6, 4.2][$i % 5],
                'bank_details'          => $province === 'Outside Zambia' ? ['bank_name' => 'Standard Bank', 'swift_code' => 'SBZAZAJJ'] : ['bank_name' => ['Zanaco', 'FNB Zambia', 'Absa Zambia', 'Stanbic Zambia'][$i % 4], 'branch' => 'Main'],
            ]);
        }
    }

    // ---------------------------------------------------------------- scenarios

    private function scenarios(): void
    {
        // 1. Local supplier wins on SI 68 margin of preference; full cycle to payment.
        $pr = $this->pr('processing', 'buyer', 'Grinding media – 80mm forged steel balls (Q1 supply)', 'Kitwe Concentrator', 'high', 140, [
            ['Forged steel grinding balls 80mm, HRC 60-65', 'tonne', 120, 15_400, 'Consumables'],
            ['Forged steel grinding balls 60mm, HRC 60-65', 'tonne', 30, 15_900, 'Consumables'],
        ], 'Ball mill 2 consumption is running at 1.4 t/day; current stock covers 18 days.');
        $this->approveFully($pr, 132);
        $rfq = $this->rfq($pr, 'Supply of forged grinding media', 128, ['grinding', 'grinding_f', 'grinding_e'], [
            'grinding'   => 2_410_000,
            'grinding_f' => 2_265_000,
            'grinding_e' => 2_455_000,
        ], 'closed');
        $po = $this->awardRfq($rfq, 'grinding', 118);
        $this->sendPo($po, 117);
        $grn = $this->grn($po, 'buyer', 96, 'full', 'Delivered to Kitwe Concentrator store. Weighbridge tickets attached.');
        $inv = $this->invoice($po, 'KFE-INV-0981', 94, 1.0);
        $this->approveInvoice($inv, 90);
        $inv->update(['status' => 'paid']);
        $this->audit('paid', $inv, 'finance', 75);

        // 2. Foreign tyres: partial delivery, supplier bills in full -> payment held.
        $pr = $this->pr('mining', 'buyer', 'OTR tyres 27.00R49 for haul trucks', 'Kalumbila Pit 2', 'urgent', 70, [
            ['OTR radial tyre 27.00R49 E4, rigid haul truck', 'each', 6, 398_000, 'Tyres'],
        ], 'Three trucks parked waiting on tyres; each idle truck costs ~200 t/day of ore movement.');
        $this->approveFully($pr, 66);
        $po = $this->directPo($pr, 'tyres', 62);
        $this->sendPo($po, 61);
        $this->grn($po, 'buyer', 22, ['0' => 4], 'Only 4 of 6 tyres on the truck. Supplier says balance ships from Durban in 3 weeks.');
        $this->invoice($po, 'GOTR-77412', 20, 1.0);

        // 3. Diesel for the fleet: local supplier, delivered, invoice matched, awaiting CFO.
        $pr = $this->pr('logistics', 'buyer', 'Diesel – December bulk supply (120,000 L)', 'Solwezi Fleet Workshop', 'high', 26, [
            ['Diesel 50ppm, delivered to site tanks', 'litre', 120_000, 27.85, 'Fuel'],
        ], 'December haulage plan; tank farm capacity 150,000 L.');
        $this->approveFully($pr, 24);
        $po = $this->directPo($pr, 'fuel', 23);
        $this->sendPo($po, 23);
        $this->grn($po, 'finance', 9, 'full', 'Dip readings verified by fleet supervisor.');
        $this->invoice($po, 'LP-2026-1204', 8, 1.004);

        // 4. Conveyor works: stage 2 of 2, waiting on the procurement manager.
        $pr = $this->pr('engineering', 'buyer', 'Conveyor CV-04 belt splicing and idler replacement', 'Kitwe Concentrator', 'normal', 6, [
            ['Hot vulcanised splice, 1200mm ST1000 belt', 'each', 2, 68_500, 'Services'],
            ['Carry idler set 1200mm, 35° troughing', 'each', 40, 3_250, 'Spares'],
            ['Return idler 1200mm', 'each', 25, 1_480, 'Spares'],
        ], 'Planned shutdown 18–19 December.');
        $this->submit($pr, 5);
        $this->approveStep($pr, 'engineer', 4, 'Shutdown window confirmed with plant manager.');

        // 5. PPE: waiting on department head.
        $pr = $this->pr('sheq', 'buyer', 'PPE replenishment – boots, hard hats, reflective vests', 'Kalumbila Pit 2', 'normal', 2, [
            ['Safety boots, steel toe, sizes 6–12', 'pair', 180, 640, 'PPE'],
            ['Hard hat with chin strap', 'each', 150, 210, 'PPE'],
            ['Reflective vest, class 2', 'each', 220, 95, 'PPE'],
        ], 'Q1 contractor mobilisation of 140 people.');
        $this->submit($pr, 1);

        // 6. Laptop request rejected.
        $pr = $this->pr('admin', 'buyer', 'Laptop for mine planning engineer', 'Lusaka Head Office', 'low', 15, [
            ['Workstation laptop, 32GB RAM, dedicated GPU', 'each', 1, 46_000, 'IT'],
        ], 'Deswik licence requires a dedicated GPU.');
        $this->submit($pr, 14);
        ApprovalLog::create(['purchase_request_id' => $pr->id, 'step_number' => 1, 'approver_id' => $this->users['engineer']->id, 'action' => 'rejected', 'comments' => 'IT has a spare workstation from the closed Chingola office – please collect that instead.', 'timestamp' => $this->ago(13)]);
        $pr->update(['status' => 'rejected', 'current_approver_id' => null]);

        // 7. Draft.
        $this->pr('admin', 'buyer', 'Camp catering – January 2027 top-up', 'Kalumbila Pit 2', 'normal', 0, [
            ['Additional meals for contractor mobilisation', 'meal', 4_200, 85, 'Catering'],
        ], 'Contractor headcount rises by 140 from 5 January.');

        // 8. Logistics RFQ open, quotes coming in (live comparison during the demo).
        $pr = $this->pr('logistics', 'buyer', 'Haulage of copper cathodes Kitwe → Dar es Salaam (Jan)', 'Kitwe Concentrator', 'high', 12, [
            ['Cathode haulage, 34t side-tipper loads incl. border clearance', 'load', 45, 64_000, 'Freight'],
        ], 'January export plan: 1,500 t cathode via Nakonde/Tunduma.');
        $this->approveFully($pr, 10);
        $this->rfq($pr, 'Cathode haulage Kitwe–Dar es Salaam, January', 8, ['haulage', 'haulage_f', 'haulage_2'], [
            'haulage'   => 2_995_000,
            'haulage_f' => 2_730_000,
        ], 'sent');

        // 9. Explosives PO in flight (sent, nothing received yet).
        $pr = $this->pr('mining', 'buyer', 'Emulsion explosives and initiating systems – December', 'Kalumbila Pit 2', 'high', 18, [
            ['Bulk emulsion explosive', 'tonne', 210, 13_900, 'Explosives'],
            ['Non-electric detonators, 9m', 'each', 2_400, 82, 'Explosives'],
        ], 'December drill & blast plan.');
        $this->approveFully($pr, 16);
        $po = $this->directPo($pr, 'explosives', 15);
        $this->sendPo($po, 14);

        // 10. Approved PR waiting for a PO (shows up in "Create PO").
        $pr = $this->pr('engineering', 'buyer', 'Hydraulic hoses and fittings – excavator fleet', 'Solwezi Fleet Workshop', 'normal', 7, [
            ['Hydraulic hose assemblies, assorted', 'each', 60, 1_850, 'Spares'],
            ['JIC fittings kit', 'kit', 6, 7_400, 'Spares'],
        ], 'Fleet PM schedule.');
        $this->approveFully($pr, 5);

        // Older history for trends: a few closed cycles earlier in the year.
        foreach ([
            [300, 'processing', 'Flotation reagents – xanthate (SIBX)', 'grinding_e', 640_000],
            [255, 'logistics', 'Tyre retreading – light vehicle fleet', 'haulage_2', 185_000],
            [210, 'admin', 'Camp catering – Q3', 'catering', 1_350_000],
            [180, 'sheq', 'Gas detectors and calibration', 'ppe', 96_000],
            [150, 'mining', 'Ground engaging tools – excavator buckets', 'tyres', 720_000],
            [120, 'engineering', 'Rebuild of crusher main shaft bearing', 'conveyor', 410_000],
        ] as [$days, $dept, $title, $vendor, $amount]) {
            $pr = $this->pr($dept, 'buyer', $title, 'Kitwe Concentrator', 'normal', $days, [[$title, 'lot', 1, $amount, 'General']], 'Routine.');
            $this->approveFully($pr, $days - 3);
            $po = $this->directPo($pr, $vendor, $days - 6);
            $this->sendPo($po, $days - 6);
            $this->grn($po, 'buyer', $days - 25, 'full', null);
            $inv = $this->invoice($po, 'INV-' . random_int(10000, 99999), $days - 27, 1.0);
            $this->approveInvoice($inv, $days - 30);
            $inv->update(['status' => 'paid']);
        }
    }

    private function construction(): void
    {
        $boq = Boq::create([
            'organisation_id'       => $this->org->id,
            'project_name'          => 'Tailings Storage Facility raise – Phase 2 earthworks',
            'boq_number'            => $this->docs->generateBoqNumber($this->org),
            'description'           => 'Downstream raise of TSF-1 embankment by 4 m, including toe drain and decant extension.',
            'total_estimated_value' => 0,
            'status'                => 'tendered',
            'created_by'            => $this->users['manager']->id,
        ]);
        $items = [
            ['Preliminaries', 'Mobilisation and site establishment', 'sum', 1, 850_000],
            ['Preliminaries', 'Survey and setting out', 'sum', 1, 165_000],
            ['Earthworks', 'Strip topsoil 150mm and stockpile', 'm²', 42_000, 18.5],
            ['Earthworks', 'Bulk fill, compacted to 95% MDD in 300mm layers', 'm³', 96_000, 92],
            ['Earthworks', 'Rock armour to upstream face', 'm³', 6_500, 310],
            ['Drainage', 'HDPE toe drain 315mm, perforated, in filter sock', 'm', 1_850, 640],
            ['Drainage', 'Graded filter sand', 'm³', 3_200, 285],
            ['Concrete', 'Decant tower extension, 30MPa reinforced concrete', 'm³', 140, 5_900],
        ];
        $total = 0;
        foreach ($items as $n => [$cat, $desc, $unit, $qty, $rate]) {
            BoqItem::create(['boq_id' => $boq->id, 'item_code' => sprintf('%02d.%03d', 1, $n + 1), 'category' => $cat, 'description' => $desc, 'unit' => $unit, 'quantity' => $qty, 'unit_rate' => $rate, 'amount' => $qty * $rate]);
            $total += $qty * $rate;
        }
        $boq->update(['total_estimated_value' => $total]);

        $tender = Tender::create([
            'organisation_id'  => $this->org->id,
            'boq_id'           => $boq->id,
            'tender_number'    => $this->docs->generateTenderNumber($this->org),
            'title'            => 'TSF-1 Phase 2 raise – earthworks contractor',
            'type'             => 'restricted',
            'publication_date' => $this->ago(40),
            'closing_date'     => $this->ago(5),
            'status'           => 'closed',
            'created_by'       => $this->users['manager']->id,
        ]);
        $bids = [['civil', 12_480_000, 82], ['civil_2', 11_950_000, 74], ['civil_f', 11_200_000, 79]];
        $lowest = min(array_column($bids, 1));
        foreach ($bids as [$v, $amount, $tech]) {
            $fin = round($lowest / $amount * 100, 2);
            TenderSubmission::create([
                'tender_id' => $tender->id, 'vendor_id' => $this->vendors[$v]->id, 'submitted_at' => $this->ago(6),
                'bid_amount' => $amount, 'technical_score' => $tech, 'financial_score' => $fin,
                'total_score' => round($tech * 0.7 + $fin * 0.3, 2), 'status' => 'submitted',
            ]);
        }
        $this->audit('created', $tender, 'manager', 40);
    }

    private function contracts(): void
    {
        $rows = [
            ['catering', 'Camp catering services – Kalumbila camp', 'rate_contract', 335, 30, 16_200_000],
            ['security', 'Site security services – all sites', 'framework', 200, 165, 8_400_000],
            ['explosives', 'Supply of explosives and blasting accessories', 'framework', 400, 330, 38_000_000],
            ['fuel', 'Bulk diesel supply agreement', 'rate_contract', 120, 245, 52_000_000],
            ['haulage_2', 'Concentrate haulage Kitwe–Kapiri', 'rate_contract', 300, 50, 22_500_000],
        ];
        foreach ($rows as [$v, $title, $type, $startedDaysAgo, $endsInDays, $value]) {
            Contract::create([
                'organisation_id' => $this->org->id,
                'vendor_id'       => $this->vendors[$v]->id,
                'contract_number' => $this->docs->generateContractNumber($this->org),
                'title'           => $title,
                'type'            => $type,
                'start_date'      => now()->subDays($startedDaysAgo),
                'end_date'        => now()->addDays($endsInDays),
                'value'           => $value,
                'status'          => $endsInDays <= 60 ? 'expiring_soon' : 'active',
                'created_by'      => $this->users['manager']->id,
            ]);
        }
    }

    private function syncBudgetSpend(): void
    {
        foreach ($this->depts as $dept) {
            $line = BudgetLine::where('department_id', $dept->id)->first();
            $committed = PurchaseRequest::where('department_id', $dept->id)->whereIn('status', ['approved', 'converted_to_po'])->sum('total_estimated_amount');
            $spent = Invoice::whereIn('status', ['paid', 'approved_for_payment'])
                ->whereHas('purchaseOrder.purchaseRequest', fn ($q) => $q->where('department_id', $dept->id))
                ->sum('total_amount');
            $line->update(['committed_amount' => max(0, $committed - $spent), 'spent_amount' => $spent]);
            $dept->update(['budget_used' => $spent]);
        }
    }

    // ---------------------------------------------------------------- helpers

    private function ago(int $days): Carbon
    {
        return now()->subDays($days)->setTime(random_int(7, 16), random_int(0, 59));
    }

    private function stamp($model, int $days): void
    {
        $t = $this->ago($days);
        $model->timestamps = false;
        $model->forceFill(['created_at' => $t, 'updated_at' => $t])->save();
        $model->timestamps = true;
    }

    private function audit(string $action, $model, string $userKey, int $days, array $new = []): void
    {
        $log = AuditLog::create([
            'organisation_id' => $this->org->id,
            'user_id'         => $this->users[$userKey]->id,
            'action'          => $action,
            'model_type'      => class_basename($model),
            'model_id'        => $model->getKey(),
            'new_values'      => $new ?: null,
            'ip_address'      => '41.72.' . random_int(1, 254) . '.' . random_int(1, 254),
        ]);
        $log->forceFill(['created_at' => $this->ago($days)])->save();
    }

    private function pr(string $dept, string $by, string $title, string $site, string $priority, int $days, array $items, string $justification): PurchaseRequest
    {
        $total = array_sum(array_map(fn ($i) => $i[2] * $i[3], $items));
        $pr = PurchaseRequest::create([
            'organisation_id'        => $this->org->id,
            'department_id'          => $this->depts[$dept]->id,
            'site'                   => $site,
            'requested_by'           => $this->users[$by]->id,
            'pr_number'              => $this->docs->generatePrNumber($this->org),
            'title'                  => $title,
            'description'            => null,
            'justification'          => $justification,
            'status'                 => 'draft',
            'priority'               => $priority,
            'required_by_date'       => now()->subDays($days)->addDays(21),
            'total_estimated_amount' => $total,
        ]);
        foreach ($items as [$desc, $uom, $qty, $price, $cat]) {
            PurchaseRequestItem::create([
                'purchase_request_id'  => $pr->id, 'description' => $desc, 'unit_of_measure' => $uom,
                'quantity_requested'   => $qty, 'unit_price_estimated' => $price, 'total_estimated' => $qty * $price, 'category' => $cat,
            ]);
        }
        $this->stamp($pr, $days);
        $this->audit('created', $pr, $by, $days, ['total' => $total]);
        return $pr;
    }

    private function workflowSteps(PurchaseRequest $pr): array
    {
        $wf = app(\App\Services\ApprovalWorkflowService::class)->getApplicableWorkflow($pr);
        return array_values($wf?->steps ?? []);
    }

    private function submit(PurchaseRequest $pr, int $days): void
    {
        $steps = $this->workflowSteps($pr);
        $pr->update(['status' => 'under_review', 'approval_step' => 0, 'current_approver_id' => $steps[0]['user_id'] ?? null]);
        $this->audit('submitted', $pr, 'buyer', $days);
    }

    private function approveStep(PurchaseRequest $pr, string $userKey, int $days, ?string $comment = null): void
    {
        $steps = $this->workflowSteps($pr);
        ApprovalLog::create(['purchase_request_id' => $pr->id, 'step_number' => $pr->approval_step + 1, 'approver_id' => $this->users[$userKey]->id, 'action' => 'approved', 'comments' => $comment, 'timestamp' => $this->ago($days)]);
        $next = $pr->approval_step + 1;
        if (isset($steps[$next])) {
            $pr->update(['approval_step' => $next, 'current_approver_id' => $steps[$next]['user_id']]);
        } else {
            $pr->update(['status' => 'approved', 'current_approver_id' => null]);
        }
        $this->audit('approved', $pr, $userKey, $days);
    }

    private function approveFully(PurchaseRequest $pr, int $days): void
    {
        $this->submit($pr, $days);
        $keys = ['department_head' => 'engineer', 'procurement_manager' => 'manager', 'cfo' => 'cfo'];
        foreach ($this->workflowSteps($pr) as $i => $step) {
            $this->approveStep($pr, $keys[$step['role']] ?? 'manager', max(0, $days - $i - 1));
        }
    }

    private function rfq(PurchaseRequest $pr, string $title, int $days, array $vendorKeys, array $quotes, string $status): Rfq
    {
        $rfq = Rfq::create([
            'organisation_id'     => $this->org->id,
            'purchase_request_id' => $pr->id,
            'rfq_number'          => $this->docs->generateRfqNumber($this->org),
            'title'               => $title,
            'description'         => 'Quotations to include delivery to site, lead time and validity of at least 30 days.',
            'deadline'            => now()->subDays($days)->addDays(7)->setTime(16, 0),
            'status'              => $status,
            'created_by'          => $this->users['buyer']->id,
        ]);
        foreach ($vendorKeys as $k) {
            $rfq->vendors()->attach($this->vendors[$k]->id, ['sent_at' => $this->ago($days), 'responded_at' => isset($quotes[$k]) ? $this->ago(max(0, $days - 4)) : null]);
        }
        foreach ($quotes as $k => $amount) {
            VendorQuote::create(['rfq_id' => $rfq->id, 'vendor_id' => $this->vendors[$k]->id, 'total_amount' => $amount, 'validity_date' => now()->subDays($days)->addDays(45), 'notes' => 'Delivered to site, VAT inclusive.']);
        }
        $this->stamp($rfq, $days);
        $this->audit('created', $rfq, 'buyer', $days);
        return $rfq;
    }

    private function poFromPr(PurchaseRequest $pr, string $vendorKey, int $days, ?float $total = null): PurchaseOrder
    {
        $vendor = $this->vendors[$vendorKey];
        $pr->load('items');
        $factor = $total ? $total / (float) $pr->total_estimated_amount : 1;
        $po = PurchaseOrder::create([
            'organisation_id'        => $this->org->id,
            'purchase_request_id'    => $pr->id,
            'vendor_id'              => $vendor->id,
            'po_number'              => $this->docs->generatePoNumber($this->org),
            'status'                 => 'draft',
            'payment_terms'          => $vendor->payment_terms,
            'delivery_address'       => $pr->site,
            'expected_delivery_date' => now()->subDays($days)->addDays(21),
            'total_amount'           => 0,
        ]);
        foreach ($pr->items as $item) {
            $unit = round((float) $item->unit_price_estimated * $factor, 2);
            PurchaseOrderItem::create(['purchase_order_id' => $po->id, 'description' => $item->description, 'unit_of_measure' => $item->unit_of_measure, 'quantity_ordered' => $item->quantity_requested, 'unit_price' => $unit, 'total' => round($unit * (float) $item->quantity_requested, 2)]);
        }
        $po->update(['total_amount' => $po->items()->sum('total')]);
        $pr->update(['status' => 'converted_to_po']);
        $this->stamp($po, $days);
        $this->audit('created', $po, 'buyer', $days, ['total' => $po->total_amount]);
        return $po;
    }

    private function directPo(PurchaseRequest $pr, string $vendorKey, int $days): PurchaseOrder
    {
        return $this->poFromPr($pr, $vendorKey, $days);
    }

    private function awardRfq(Rfq $rfq, string $vendorKey, int $days): PurchaseOrder
    {
        $quote = $rfq->quotes()->where('vendor_id', $this->vendors[$vendorKey]->id)->first();
        $po = $this->poFromPr($rfq->purchaseRequest, $vendorKey, $days, (float) $quote->total_amount);
        $quote->update(['is_awarded' => true, 'awarded_by' => $this->users['manager']->id, 'awarded_at' => $this->ago($days)]);
        $rfq->update(['status' => 'awarded']);
        $this->audit('quote_selected', $rfq, 'manager', $days, ['vendor' => $this->vendors[$vendorKey]->name]);
        return $po;
    }

    private function sendPo(PurchaseOrder $po, int $days): void
    {
        $po->update(['status' => 'sent', 'approved_by' => $this->users['manager']->id]);
        $this->audit('approved', $po, 'manager', $days, ['status' => 'sent']);
    }

    /** @param string|array $qty 'full' or [lineIndex => qty] */
    private function grn(PurchaseOrder $po, string $by, int $days, $qty, ?string $notes): GoodsReceiptNote
    {
        $grn = GoodsReceiptNote::create([
            'organisation_id'   => $this->org->id,
            'purchase_order_id' => $po->id,
            'grn_number'        => $this->docs->generateGrnNumber($this->org),
            'received_by'       => $this->users[$by]->id,
            'received_at'       => $this->ago($days),
            'status'            => 'complete',
            'notes'             => $notes,
        ]);
        $full = true;
        foreach ($po->items()->get()->values() as $i => $item) {
            $q = $qty === 'full' ? (float) $item->quantity_ordered : (float) ($qty[(string) $i] ?? 0);
            if ($q < (float) $item->quantity_ordered) {
                $full = false;
            }
            if ($q > 0) {
                GrnItem::create(['grn_id' => $grn->id, 'po_item_id' => $item->id, 'quantity_received' => $q, 'condition' => 'good']);
            }
        }
        $grn->update(['status' => $full ? 'complete' : 'partial']);
        $po->update(['status' => $full ? 'received' : 'partially_received']);
        $this->stamp($grn, $days);
        $this->audit('created', $grn, $by, $days);
        return $grn;
    }

    private function invoice(PurchaseOrder $po, string $vendorRef, int $days, float $factor): Invoice
    {
        $inv = Invoice::create([
            'organisation_id'         => $this->org->id,
            'vendor_id'               => $po->vendor_id,
            'purchase_order_id'       => $po->id,
            'invoice_number'          => $vendorRef,
            'internal_invoice_number' => $this->docs->generateInvoiceNumber($this->org),
            'invoice_date'            => now()->subDays($days),
            'due_date'                => now()->subDays($days)->addDays(30),
            'total_amount'            => round((float) $po->total_amount * $factor, 2),
            'status'                  => 'received',
        ]);
        app(ThreeWayMatchingService::class)->matchInvoice($inv);
        $this->stamp($inv, $days);
        $this->audit('created', $inv, 'finance', $days, ['amount' => $inv->total_amount]);
        return $inv->fresh();
    }

    private function approveInvoice(Invoice $inv, int $days): void
    {
        $inv->update(['status' => 'approved_for_payment']);
        $this->audit('approved_for_payment', $inv, 'cfo', $days);
    }
}
