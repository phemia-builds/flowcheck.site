@php
    $brand = config('app.name');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $brand }} — Procure-to-pay and local-content compliance for Zambian mining, construction and logistics</title>
    <meta name="description" content="{{ $brand }} takes every purchase from request to payment: approvals, quotes, purchase orders, goods receipt and 3-way invoice matching, with SI 68 local-content reporting built in. Built in Zambia for mines, contractors and haulers.">
    <meta property="og:title" content="{{ $brand }} — Pay only for what arrived">
    <meta property="og:description" content="Procure-to-pay and SI 68 local-content reporting for Zambia's mines, contractors and logistics companies.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=space-grotesk:400,500,600,700&display=swap" rel="stylesheet"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif; }
        html { scroll-behavior: smooth; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased" x-data="{ menu: false }">

{{-- Nav --}}
<header class="fixed inset-x-0 top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-5">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600">
                <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/></svg>
            </span>
            <span class="text-lg font-bold tracking-tight">{{ $brand }}</span>
        </a>
        <nav class="hidden items-center gap-1 md:flex">
            <a href="#how" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">How it works</a>
            <a href="#sectors" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Sectors</a>
            <a href="#local-content" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Local content</a>
            <a href="#faq" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">FAQ</a>
        </nav>
        <div class="hidden items-center gap-2 md:flex">
            <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Sign in</a>
            <a href="#pilot" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-blue-700">Join the pilot</a>
        </div>
        <button @click="menu = !menu" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>
    <div x-show="menu" x-cloak @click.outside="menu = false" class="border-t border-slate-200 bg-white px-5 py-3 md:hidden">
        <a @click="menu=false" href="#how" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700">How it works</a>
        <a @click="menu=false" href="#sectors" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700">Sectors</a>
        <a @click="menu=false" href="#local-content" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700">Local content</a>
        <a @click="menu=false" href="#faq" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700">FAQ</a>
        <div class="mt-2 flex gap-2 border-t border-slate-100 pt-3">
            <a href="{{ route('login') }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-center text-sm font-semibold">Sign in</a>
            <a @click="menu=false" href="#pilot" class="flex-1 rounded-lg bg-blue-600 px-3 py-2 text-center text-sm font-bold text-white">Join the pilot</a>
        </div>
    </div>
</header>

{{-- Hero --}}
<section class="bg-gradient-to-br from-blue-50/60 via-white to-emerald-50/40 pt-28 pb-16 md:pt-36 md:pb-24">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 lg:grid-cols-2">
        <div>
            <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Built in Zambia &middot; SI 68 local-content ready
            </p>
            <h1 class="text-4xl font-bold leading-[1.08] tracking-tight md:text-6xl">
                Pay only for what <span class="text-blue-600">actually arrived.</span>
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
                {{ $brand }} takes every purchase from request to payment — approvals, quotes, purchase orders, goods receipt and 3-way invoice matching — and reports your local-content spend as you go. Built for mines, contractors and logistics companies.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="#pilot" class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 hover:bg-blue-700">Join the pilot programme</a>
                <a href="#how" class="rounded-xl border-2 border-slate-200 bg-white px-6 py-3 text-sm font-bold hover:border-slate-300">See how it works</a>
            </div>
            <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                <li class="flex items-center gap-1.5"><svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Kwacha-first</li>
                <li class="flex items-center gap-1.5"><svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Works in a browser on site</li>
                <li class="flex items-center gap-1.5"><svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Full audit trail</li>
            </ul>
        </div>

        {{-- Product preview built from real screens --}}
        <div class="relative">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl shadow-slate-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">RFQ-2026-00002 &middot; Forged grinding media</p>
                        <p class="text-sm font-bold">Quote comparison</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">15% local preference</span>
                </div>
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5">
                        <div><p class="font-semibold">Kafue Forge &amp; Engineering</p><p class="text-xs text-emerald-700">Citizen-owned &middot; Ranked #1</p></div>
                        <p class="font-bold">K2,410,000</p>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2.5">
                        <div><p class="font-semibold">Chingola Mill Supplies</p><p class="text-xs text-emerald-700">Citizen-empowered</p></div>
                        <p class="font-semibold text-slate-700">K2,455,000</p>
                    </div>
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2.5">
                        <div><p class="font-semibold">Transvaal Grinding Media</p><p class="text-xs text-slate-500">Foreign &middot; evaluated at K2,604,750</p></div>
                        <p class="font-semibold text-slate-700">K2,265,000</p>
                    </div>
                </div>
            </div>
            <div class="relative z-10 -mt-5 ml-6 w-72 rounded-2xl border border-red-100 bg-white p-4 shadow-xl shadow-slate-900/10 md:-ml-8">
                <p class="text-xs font-semibold uppercase tracking-wide text-red-600">Payment on hold</p>
                <p class="mt-1 text-sm font-bold">OTR tyres 27.00R49 &times; 6</p>
                <div class="mt-2 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded bg-slate-50 p-1.5"><p class="text-slate-500">Ordered</p><p class="font-bold">6</p></div>
                    <div class="rounded bg-amber-50 p-1.5"><p class="text-slate-500">Received</p><p class="font-bold text-amber-700">4</p></div>
                    <div class="rounded bg-red-50 p-1.5"><p class="text-slate-500">Invoiced</p><p class="font-bold text-red-700">6</p></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">K796,000 not released until the balance arrives.</p>
            </div>
        </div>
    </div>
</section>

{{-- Problem --}}
<section class="py-20">
    <div class="mx-auto max-w-7xl px-5">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-blue-600">The problem</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight md:text-4xl">Purchasing still runs on WhatsApp, email and spreadsheets.</h2>
            <p class="mt-4 text-lg text-slate-600">Requests get lost between site and head office, approvals wait on one person's inbox, and finance pays invoices without proof the goods reached site. When the Ministry asks how much you spent with Zambian suppliers, someone rebuilds it by hand.</p>
        </div>
        <div class="mt-12 grid gap-5 md:grid-cols-3">
            @foreach([
                ['Slow, invisible approvals', 'A request for urgent spares can sit for days because no one can see whose desk it is on.', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Paying for goods that never arrived', 'Invoices are checked against the PO, not against what the storeman actually signed for.', 'M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4a2 2 0 00-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z'],
                ['Local-content reporting by hand', 'SI 68 of 2025 requires mining companies to reserve part of their procurement for Zambian-owned suppliers and to report on it.', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.59a1 1 0 01.7.29l5.42 5.42a1 1 0 01.29.7V19a2 2 0 01-2 2z'],
            ] as [$t, $d, $icon])
            <div class="rounded-2xl border border-slate-200 p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100"><svg class="h-5 w-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                <h3 class="mt-4 font-bold">{{ $t }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $d }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- How it works --}}
<section id="how" class="scroll-mt-16 bg-slate-50 py-20">
    <div class="mx-auto max-w-7xl px-5">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-blue-600">How it works</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight md:text-4xl">One trail from request to payment.</h2>
            <p class="mt-4 text-lg text-slate-600">Every step is recorded against the same document number, so anyone can see where a purchase is and who it is waiting on.</p>
        </div>
        <ol class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            @foreach([
                ['Request', 'Site raises a requisition with items, site and budget line.'],
                ['Approve', 'Routed by amount and department. Budget is checked and reserved.'],
                ['Source', 'RFQ to invited suppliers or a scored tender for works.'],
                ['Order', 'Award creates the purchase order and PDF for the supplier.'],
                ['Receive', 'Stores records what arrived, in what condition.'],
                ['Match & pay', 'Invoice is checked against PO and receipts before payment.'],
            ] as $i => [$t, $d])
            <li class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white">{{ $i + 1 }}</span>
                <h3 class="mt-3 font-bold">{{ $t }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
            </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Sectors --}}
<section id="sectors" class="scroll-mt-16 py-20">
    <div class="mx-auto max-w-7xl px-5">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-blue-600">Built for how you operate</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight md:text-4xl">Mining, construction and logistics.</h2>
        </div>
        <div class="mt-12 grid gap-6 lg:grid-cols-3">
            @foreach([
                ['Mining & processing', 'bg-amber-50 text-amber-800', [
                    'Approval chains by amount: department head, procurement, CFO',
                    'Quotes ranked with the SI 68 margin of preference applied',
                    'Local-content share tracked against your target, core and non-core',
                    'Partial deliveries of tyres, spares and reagents held against invoices',
                ]],
                ['Construction & contractors', 'bg-blue-50 text-blue-800', [
                    'Bills of quantities by section, with PDF export',
                    'Tenders with 70/30 technical and financial scoring',
                    'Award turns straight into a contract with value and dates',
                    'Supplier records with PACRA, ZPPA and NCC grade',
                ]],
                ['Logistics & fleet', 'bg-emerald-50 text-emerald-800', [
                    'Fuel, tyres and parts bought against fleet budgets',
                    'Haulage RFQs compared side by side',
                    'Rate contracts with expiry alerts before they lapse',
                    'Receipts recorded at the workshop, not reconstructed later',
                ]],
            ] as [$t, $chip, $points])
            <div class="flex flex-col rounded-2xl border border-slate-200 p-7">
                <span class="w-fit rounded-full px-3 py-1 text-xs font-bold {{ $chip }}">{{ $t }}</span>
                <ul class="mt-5 space-y-3">
                    @foreach($points as $p)
                    <li class="flex gap-2.5 text-sm text-slate-700"><svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>{{ $p }}</li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Local content --}}
<section id="local-content" class="scroll-mt-16 bg-slate-900 py-20 text-white">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 lg:grid-cols-2">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-400">Local content, measured</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight md:text-4xl">Know your SI 68 position every day, not at year end.</h2>
            <p class="mt-4 text-lg text-slate-300">Each supplier carries its ownership category and citizen shareholding. {{ $brand }} applies your preference margin when ranking quotes and shows what share of committed spend went to citizen-owned and citizen-empowered companies, with a CSV you can hand to auditors.</p>
            <p class="mt-4 text-sm text-slate-400">The target, preference margin and matching tolerance are settings, so they can follow the regulations and your own policy as they change.</p>
        </div>
        <div class="rounded-2xl bg-white/5 p-6 ring-1 ring-white/10">
            <p class="text-sm text-slate-400">Local content share, year to date</p>
            <p class="mt-1 text-5xl font-bold text-emerald-400">56.9%</p>
            <div class="relative mt-4 h-2 rounded-full bg-white/10"><div class="h-2 rounded-full bg-emerald-400" style="width:56.9%"></div><div class="absolute -top-1 h-4 w-0.5 bg-white" style="left:20%"></div></div>
            <p class="mt-2 text-xs text-slate-400">Target 20% (marker) &middot; demo data</p>
            <div class="mt-6 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-white/5 p-3"><p class="text-slate-400">Core goods &amp; services</p><p class="text-lg font-bold">52.2% local</p></div>
                <div class="rounded-xl bg-white/5 p-3"><p class="text-slate-400">Non-core services</p><p class="text-lg font-bold">94.1% local</p></div>
            </div>
        </div>
    </div>
</section>

{{-- Features + roadmap --}}
<section class="py-20">
    <div class="mx-auto max-w-7xl px-5">
        <div class="grid gap-12 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-600">In the product today</p>
                <div class="mt-6 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    @foreach([
                        ['Purchase requests &amp; approvals', 'Multi-step chains by amount and department, with comments and notifications.'],
                        ['RFQs &amp; quote comparison', 'Record quotes from email or WhatsApp; rank with local preference.'],
                        ['Purchase orders', 'Created from awards or approved requests, with supplier-ready PDF.'],
                        ['Goods receipt', 'Partial deliveries, condition of goods, delivery note upload.'],
                        ['3-way invoice matching', 'Invoice vs PO vs receipts with tolerance; payment blocked on mismatch.'],
                        ['Budgets', 'Department budgets with committed and spent amounts.'],
                        ['Tenders &amp; BOQs', 'Bills of quantities, scored bids, award to contract.'],
                        ['Reports &amp; audit trail', 'Spend, invoice ageing, supplier performance, local content, who-did-what.'],
                    ] as [$t, $d])
                    <div><h3 class="font-bold">{!! $t !!}</h3><p class="mt-1 text-sm text-slate-600">{{ $d }}</p></div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-dashed border-slate-300 p-6">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Next, shaped by pilot customers</p>
                <ul class="mt-4 space-y-3 text-sm text-slate-700">
                    <li><strong>Supplier portal</strong> — suppliers submit quotes and invoices themselves.</li>
                    <li><strong>Mobile goods receipt</strong> — photos and signatures at the gate.</li>
                    <li><strong>ZRA Smart Invoice</strong> checks on supplier invoices.</li>
                    <li><strong>AI assistant access</strong> through the Model Context Protocol (MCP), so tools like Claude can answer "what's waiting on me?" from your data, with your permissions.</li>
                    <li><strong>Accounting exports</strong> for Sage, QuickBooks and Pastel.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section id="faq" class="scroll-mt-16 bg-slate-50 py-20">
    <div class="mx-auto max-w-3xl px-5">
        <h2 class="text-3xl font-bold tracking-tight">Questions</h2>
        <div class="mt-8 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
            @foreach([
                ['Who is the pilot for?', 'Mining companies, their contractors and suppliers, construction firms and logistics operators in Zambia that buy regularly and want approvals, receipts and payments in one place.'],
                ['Do we have to change how we approve purchases?', 'No. You set up your own approval chains by amount and department, and your own users and roles.'],
                ['How does 3-way matching work?', 'When an invoice is captured against a purchase order, it is compared with the value of goods actually received. If it is outside your tolerance, the invoice is held and cannot be approved for payment until it is resolved.'],
                ['How is local content calculated?', 'Each supplier is classified by ownership (citizen-owned, citizen-empowered, locally registered or foreign). Committed spend on purchase orders is totalled by category for any date range.'],
                ['Where is our data hosted?', 'Each organisation\'s data is kept separate within the platform, with role-based access, optional two-factor sign-in for admins and a full audit log. Hosting options for pilot customers are agreed during onboarding.'],
                ['What does it cost?', 'A monthly subscription in kwacha based on users and modules. Terms for pilot organisations are agreed during onboarding.'],
            ] as $i => [$qq, $a])
            <div x-data="{ open: {{ $i === 0 ? 'true' : 'false' }} }" class="px-6">
                <button @click="open = !open" class="flex w-full items-center justify-between py-5 text-left font-semibold">
                    {{ $qq }}
                    <svg :class="open && 'rotate-45'" class="h-5 w-5 flex-shrink-0 text-slate-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                </button>
                <p x-show="open" x-cloak class="pb-5 text-sm leading-relaxed text-slate-600">{{ $a }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Pilot form --}}
<section id="pilot" class="scroll-mt-16 bg-gradient-to-br from-blue-700 to-blue-900 py-20 text-white">
    <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-2">
        <div>
            <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Join the pilot programme.</h2>
            <p class="mt-4 text-lg text-blue-100">We are onboarding a small group of Zambian mining, construction and logistics companies. Pilot members get early access, help setting up their approval chains and suppliers, and a direct say in what we build next.</p>
            <ul class="mt-6 space-y-2 text-blue-100">
                <li>&bull; A guided demo with your own example purchases</li>
                <li>&bull; Supplier list import and local-content classification</li>
                <li>&bull; Early access to new modules as they ship</li>
            </ul>
        </div>
        <div class="rounded-2xl bg-white p-6 text-slate-900 shadow-2xl md:p-8">
            @if(session('waitlist_success'))
                <div class="py-10 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100"><svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                    <h3 class="mt-4 text-xl font-bold">Thank you — you're on the list.</h3>
                    <p class="mt-2 text-sm text-slate-600">We'll be in touch shortly to arrange a demo.</p>
                </div>
            @else
            <form method="POST" action="{{ route('waitlist.store') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="source" value="{{ request('src', 'website') }}">
                <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                @if($errors->any())
                    <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700 sm:col-span-2">{{ $errors->first() }}</div>
                @endif
                <div>
                    <label class="mb-1 block text-sm font-medium">Full name *</label>
                    <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Work email *</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Company *</label>
                    <input name="company" value="{{ old('company') }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Phone / WhatsApp</label>
                    <input name="phone" value="{{ old('phone') }}" placeholder="+260" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Your role</label>
                    <input name="role" value="{{ old('role') }}" placeholder="e.g. Procurement Manager" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Sector *</label>
                    <select name="sector" required class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Select…</option>
                        @foreach(\App\Models\WaitlistSignup::SECTORS as $k => $label)
                            <option value="{{ $k }}" @selected(old('sector') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Company size</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['1-50', '51-250', '251-1000', '1000+'] as $size)
                        <label class="cursor-pointer"><input type="radio" name="company_size" value="{{ $size }}" class="peer sr-only" @checked(old('company_size') === $size)><span class="inline-block rounded-lg border border-slate-300 px-3 py-1.5 text-sm peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700">{{ $size }} staff</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium">What slows your purchasing down today?</label>
                    <textarea name="pain_point" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">{{ old('pain_point') }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="wants_demo" value="1" checked class="rounded border-slate-300 text-blue-600"> I'd like a live demo</label>
                <button type="submit" class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white hover:bg-blue-700 sm:col-span-2">Request pilot access</button>
                <p class="text-xs text-slate-500 sm:col-span-2">We only use your details to contact you about the pilot.</p>
            </form>
            @endif
        </div>
    </div>
</section>

<footer class="bg-slate-950 py-10 text-slate-400">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-5 text-sm md:flex-row">
        <p><span class="font-bold text-white">{{ $brand }}</span> &middot; Procure-to-pay for Zambian industry</p>
        <p>&copy; {{ date('Y') }} {{ $brand }}. Lusaka, Zambia.</p>
        <a href="{{ route('login') }}" class="hover:text-white">Customer sign in</a>
    </div>
</footer>
</body>
</html>
