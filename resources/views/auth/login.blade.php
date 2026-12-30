<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} &mdash; Sign In</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-slate-900">
<div class="relative min-h-screen overflow-hidden bg-blue-50/60 lg:grid lg:grid-cols-[1.15fr_1fr]">

    {{-- Background wave --}}
    <svg class="pointer-events-none absolute inset-0 hidden h-full w-full lg:block" viewBox="0 0 1000 600" preserveAspectRatio="none" aria-hidden="true">
        <path d="M500 0C440 150 610 260 545 390 500 480 450 540 390 600H1000V0Z" fill="#DBE6FD"/>
        <path d="M620 0C480 100 500 220 545 330 590 450 500 520 420 600H1000V0Z" fill="#F5F7FF"/>
    </svg>

    {{-- Brand side (large screens) --}}
    <aside class="relative hidden flex-col justify-between gap-8 px-12 py-10 lg:flex xl:px-20">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-3 self-start">
            <svg class="h-12 w-11 flex-none" viewBox="0 0 48 52" fill="none" aria-hidden="true">
                    <path d="M41 14.5 24 4.5 5 15.5v21l19 11 19-11V27" stroke="#2563EB" stroke-width="8" stroke-linejoin="round"/>
                    <path d="m16 25 8 8 18-17" stroke="#2563EB" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            <span class="text-3xl font-bold tracking-tight text-slate-900">{{ config('app.name') }}</span>
        </a>

        <div class="max-w-xl">
            <h1 class="text-4xl font-bold leading-[1.08] tracking-tight text-slate-900 xl:text-6xl">Pay only for what <span class="text-blue-800">actually</span> arrived.</h1>
            <p class="mt-4 max-w-md text-lg text-slate-600 xl:text-xl">Procure-to-pay for mining, construction and logistics.</p>

            {{-- Illustration of an approval in progress --}}
            <div class="relative mt-10 max-w-md select-none" aria-hidden="true">
                <div class="absolute -left-6 top-12 h-32 w-24 -rotate-6 rounded-xl bg-blue-200/50"></div>
                <div class="absolute -right-4 -bottom-4 h-32 w-48 -rotate-6 rounded-xl bg-blue-200/50"></div>
                <div class="relative -rotate-3 rounded-2xl bg-white p-5 shadow-xl shadow-blue-900/10">
                    <div class="flex items-center justify-between">
                        <p class="font-bold text-slate-900">Purchase Request</p>
                        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">Pending Approval</span>
                    </div>
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50">
                            <svg class="h-7 w-7 text-blue-700" viewBox="0 0 24 24" fill="#93B4F8" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M4 16a8 8 0 0 1 16 0M10 8.3V6h4v2.3M2.5 16h19v2.5h-19z"/></svg>
                        </span>
                        <span><span class="block text-sm font-semibold text-slate-900">Safety Helmets</span><span class="block text-xs text-slate-500">Qty: 100 &bull; Supplier: ABC Supplies</span></span>
                    </div>
                    <ul class="mt-3 space-y-2.5 text-sm text-slate-700">
                        <li class="flex items-center gap-3"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-700 text-white"><svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>Requested by Jane Doe<span class="ml-auto mr-16 text-xs text-slate-400">2h ago</span></li>
                        <li class="flex items-center gap-3"><span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-700 text-white"><svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>Approved by Finance Team<span class="ml-auto mr-16 text-xs text-slate-400">1h ago</span></li>
                        <li class="flex items-center gap-3 font-semibold text-blue-700"><span class="h-5 w-5 rounded-full border-2 border-blue-300"></span>Awaiting Procurement Approval</li>
                    </ul>
                </div>
                <div class="absolute -right-6 top-12 hidden w-52 xl:flex xl:-right-36 -rotate-3 items-center gap-3 rounded-2xl bg-white p-4 shadow-xl shadow-blue-900/15">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><span class="scale-150"><svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span></span>
                    <span><span class="block font-bold text-slate-900">Approved</span><span class="block text-xs text-slate-500">Purchase request approved successfully</span></span>
                </div>
            </div>
        </div>

        <p class="border-l-4 border-blue-600 pl-4 text-sm text-slate-600">Smarter procurement. Greater control.</p>
    </aside>

    {{-- Sign-in card --}}
    <main class="relative flex min-h-screen items-center justify-center px-4 py-8 sm:px-8">
        <div class="w-full max-w-md rounded-3xl bg-white p-7 shadow-2xl shadow-blue-900/10 sm:p-10">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                <svg class="h-11 w-10 flex-none" viewBox="0 0 48 52" fill="none" aria-hidden="true">
                    <path d="M41 14.5 24 4.5 5 15.5v21l19 11 19-11V27" stroke="#2563EB" stroke-width="8" stroke-linejoin="round"/>
                    <path d="m16 25 8 8 18-17" stroke="#2563EB" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="text-2xl font-bold tracking-tight">{{ config('app.name') }}</span>
            </a>

            <h2 class="mt-5 text-3xl font-bold tracking-tight">Welcome back</h2>
            <p class="mt-1.5 text-slate-500">Sign in to your {{ config('app.name') }} account.</p>

            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div class="mt-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            @if(session('success'))<p class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>@endif
                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4" x-data="{ show: false, busy: false }" @submit="busy = true">
                    @csrf
    
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Work email</label>
                        <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                            class="w-full rounded-lg border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            placeholder="you@company.co.zm">
                        </div>
                    </div>
    
                    <div>
                        <div class="flex items-center justify-between"><label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label><a href="{{ route('password.request') }}" class="mb-1.5 text-sm text-blue-600 hover:underline">Forgot password?</a></div>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                                class="w-full rounded-lg border border-slate-300 bg-white py-3 pl-11 pr-16 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                                placeholder="Enter your password">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-blue-600 hover:text-blue-800"
                                :aria-label="show ? 'Hide password' : 'Show password'" x-text="show ? 'Hide' : 'Show'">Show</button>
                        </div>
                    </div>
    
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        Keep me signed in
                    </label>
    
                    <button type="submit" :disabled="busy"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-70">
                        <svg x-show="busy" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                        <span x-text="busy ? 'Signing in…' : 'Sign in'">Sign in</span>
                        <span x-show="!busy"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
                    </button>
                </form>

            <div class="mt-6 flex items-center gap-3 text-sm text-slate-500">
                <span class="h-px flex-1 bg-slate-200"></span>New to {{ config('app.name') }}?<span class="h-px flex-1 bg-slate-200"></span>
            </div>
            <a href="{{ url('/#pilot') }}" class="mt-3 flex items-center justify-center gap-2 rounded-lg border border-blue-500 py-3 text-sm font-semibold text-blue-600 hover:bg-blue-50">Join the pilot programme <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
        </div>
    </main>
</div>
</body>
</html>
