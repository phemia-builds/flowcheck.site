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
<body class="font-sans antialiased bg-white text-slate-900">
<div class="min-h-screen lg:grid lg:grid-cols-2">

    {{-- Brand panel (large screens) --}}
    <aside class="relative hidden overflow-hidden bg-slate-900 lg:flex lg:flex-col lg:justify-between p-12 xl:p-16">
        <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-blue-600/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>

        <a href="{{ url('/') }}" class="relative inline-flex items-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/></svg>
            </span>
            <span class="text-2xl font-bold tracking-tight text-white">{{ config('app.name') }}</span>
        </a>

        <div class="relative max-w-md">
            <h1 class="text-4xl font-bold leading-tight tracking-tight text-white xl:text-5xl">
                Pay only for what <span class="text-blue-400">actually arrived.</span>
            </h1>
            <p class="mt-4 text-lg text-slate-300">Procure-to-pay for mining, construction and logistics.</p>

            <ul class="mt-8 space-y-4 text-slate-200">
                @foreach([
                    ['Approvals in minutes', 'Requests route to the right approver, with budgets checked before money is committed.'],
                    ['3-way invoice matching', 'Invoices are checked against the order and the goods received before anyone pays.'],
                    ['Local-content reporting', 'Track spend with citizen-owned suppliers under SI 68 of 2025 as you go.'],
                ] as [$title, $text])
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full bg-blue-600/20 text-blue-400">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <span><span class="block font-semibold text-white">{{ $title }}</span><span class="text-sm text-slate-400">{{ $text }}</span></span>
                </li>
                @endforeach
            </ul>

            {{-- Illustrative example of a matched-invoice hold --}}
            <div class="mt-10 rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-400">Example &middot; invoice check</p>
                    <span class="rounded-full bg-amber-400/15 px-2 py-0.5 text-xs font-semibold text-amber-300">On hold</span>
                </div>
                <p class="mt-2 text-sm text-white">Invoice bills <span class="font-semibold">40 tyres</span>; only <span class="font-semibold">32 received</span>.</p>
                <p class="mt-1 text-xs text-slate-400">Payment paused until the difference is resolved.</p>
            </div>
        </div>

        <p class="relative text-xs text-slate-500">&copy; {{ date('Y') }} {{ config('app.name') }} &middot; Built in Zambia</p>
    </aside>

    {{-- Sign-in form --}}
    <main class="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-12 lg:bg-white">
        <div class="w-full max-w-sm">

            {{-- Logo for small screens --}}
            <a href="{{ url('/') }}" class="mb-10 inline-flex items-center gap-2.5 lg:hidden">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600">
                    <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/></svg>
                </span>
                <span class="text-2xl font-bold tracking-tight">{{ config('app.name') }}</span>
            </a>

            <h2 class="text-2xl font-bold tracking-tight">Welcome back</h2>
            <p class="mt-1.5 text-sm text-slate-500">Sign in to your {{ config('app.name') }} account.</p>

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div class="mt-6 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" x-data="{ show: false, busy: false }" @submit="busy = true">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Work email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                        placeholder="you@company.co.zm">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password"
                            class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-4 pr-16 text-sm shadow-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            placeholder="••••••••">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-slate-500 hover:text-slate-800"
                            :aria-label="show ? 'Hide password' : 'Show password'" x-text="show ? 'Hide' : 'Show'">Show</button>
                    </div>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    Keep me signed in
                </label>

                <button type="submit" :disabled="busy"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-70">
                    <svg x-show="busy" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    <span x-text="busy ? 'Signing in…' : 'Sign in'">Sign in</span>
                </button>
            </form>

            <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4 text-sm lg:bg-slate-50">
                <p class="font-medium text-slate-900">New to {{ config('app.name') }}?</p>
                <p class="mt-0.5 text-slate-500">Accounts are set up for pilot companies. <a href="{{ url('/#pilot') }}" class="font-semibold text-blue-600 hover:text-blue-700">Join the pilot programme &rarr;</a></p>
            </div>

            <p class="mt-6 text-xs text-slate-400"><a href="{{ url('/') }}" class="hover:text-slate-600">&larr; Back to home</a></p>
        </div>
    </main>
</div>
</body>
</html>
