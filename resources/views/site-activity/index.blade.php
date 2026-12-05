<x-app-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Site activity</h1>
        <p class="text-sm text-gray-500 mt-1">Who is visiting {{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'the website' }}, where they come from, and who is signing in. Visitors are counted once per day; bots are left out.</p>
    </div>

    {{-- Headline numbers --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['Visitors today', $stats['today'], null],
            ['Visitors, last 7 days', $stats['week'], null],
            ['Visitors, last 30 days', $stats['month'], null],
            ['Pilot requests, last 7 days', $stats['pilot_week'], $stats['pilot_all'] . ' in total'],
        ] as [$label, $value, $note])
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <p class="text-sm text-gray-500">{{ $label }}</p>
            <p class="text-3xl font-semibold text-gray-900 mt-1 tabular-nums">{{ number_format($value) }}</p>
            @if($note)<p class="text-xs text-gray-400 mt-1">{{ $note }}</p>@endif
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Daily visitors: one series, so no legend; hover shows the value --}}
        @php $max = max(1, $days->max()); @endphp
        <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 shadow-sm p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-base font-semibold text-gray-900">Visitors per day</h2>
                <span class="text-xs text-gray-400">Last 14 days</span>
            </div>
            <div class="mt-6 flex h-40 items-end gap-0.5 border-b border-gray-200" role="img" aria-label="Visitors per day over the last 14 days">
                @foreach($days as $date => $count)
                    <div class="group relative flex h-full flex-1 items-end justify-center">
                        <div class="w-full max-w-[28px] rounded-t bg-blue-600 group-hover:bg-blue-700 transition-colors" style="height: {{ $count ? max(3, round($count / $max * 100)) : 0 }}%"></div>
                        <div class="pointer-events-none absolute bottom-full mb-1 hidden whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-xs text-white group-hover:block">
                            {{ \Carbon\Carbon::parse($date)->format('D d M') }}: <span class="font-semibold">{{ $count }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-xs text-gray-400">
                <span>{{ \Carbon\Carbon::parse($days->keys()->first())->format('d M') }}</span>
                <span>Peak: {{ $days->max() }} a day</span>
                <span>Today</span>
            </div>
            <details class="mt-3 text-xs text-gray-500">
                <summary class="cursor-pointer hover:text-gray-700">Show as table</summary>
                <table class="mt-2 w-full">
                    @foreach($days->reverse() as $date => $count)
                        <tr class="border-t border-gray-100"><td class="py-1">{{ \Carbon\Carbon::parse($date)->format('D d M') }}</td><td class="py-1 text-right tabular-nums">{{ $count }}</td></tr>
                    @endforeach
                </table>
            </details>
        </div>

        {{-- Where they come from --}}
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
            <h2 class="text-base font-semibold text-gray-900">Where visitors come from</h2>
            <p class="text-xs text-gray-400 mb-3">Last 30 days</p>
            <table class="w-full text-sm">
                @forelse($sources as $s)
                    <tr class="border-t border-gray-100"><td class="py-2 text-gray-700 truncate max-w-[180px]">{{ $s->source }}</td><td class="py-2 text-right tabular-nums text-gray-900">{{ $s->visitors }}</td></tr>
                @empty
                    <tr><td class="py-4 text-gray-500">No visits yet.</td></tr>
                @endforelse
            </table>
            @if($devices->isNotEmpty())
                <p class="mt-4 text-xs text-gray-500">Phone {{ $devices['mobile'] ?? 0 }} &middot; Computer {{ $devices['desktop'] ?? 0 }}</p>
            @endif
            <p class="mt-3 text-xs text-gray-400">Tip: share links as <span class="font-mono">{{ url('/') }}?utm_source=izic</span> to see which channel brings people.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Recent visits --}}
        <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="px-6 py-4 border-b border-gray-100"><h2 class="text-base font-semibold text-gray-900">Recent visits</h2></div>
            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-6 py-2 text-left text-xs font-medium text-gray-500 uppercase">When</th>
                    <th class="px-6 py-2 text-left text-xs font-medium text-gray-500 uppercase">Page</th>
                    <th class="px-6 py-2 text-left text-xs font-medium text-gray-500 uppercase">From</th>
                    <th class="px-6 py-2 text-left text-xs font-medium text-gray-500 uppercase">Device</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recent as $v)
                    <tr>
                        <td class="px-6 py-2 text-gray-500 whitespace-nowrap" title="{{ $v->created_at->format('d M Y H:i') }}">{{ $v->created_at->diffForHumans() }}</td>
                        <td class="px-6 py-2 text-gray-900">{{ ['/' => 'Home page', '/auth/login' => 'Sign-in page', '/accept-invitation' => 'Account activation'][$v->path] ?? $v->path }}</td>
                        <td class="px-6 py-2 text-gray-700">{{ $v->utm_source ?: ($v->referrer_host ?: 'Direct') }}</td>
                        <td class="px-6 py-2 text-gray-500">{{ $v->device === 'mobile' ? 'Phone' : 'Computer' }}{{ $v->browser ? ' · ' . $v->browser : '' }}{{ $v->country ? ' · ' . $v->country : '' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-6 py-6 text-center text-gray-500">No visits recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Sign-ins --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-semibold text-gray-900 mb-3">Latest sign-ins</h2>
                <ul class="space-y-2 text-sm">
                    @forelse($signIns as $u)
                        <li class="flex justify-between gap-3">
                            <span class="min-w-0"><span class="text-gray-900">{{ $u->name }}</span><span class="block text-xs text-gray-500 truncate">{{ $u->organisation?->name }}</span></span>
                            <span class="text-xs text-gray-400 whitespace-nowrap">{{ $u->last_login_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500">Nobody has signed in yet.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Pilot requests --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <div class="flex items-baseline justify-between mb-3">
                    <h2 class="text-base font-semibold text-gray-900">Pilot requests</h2>
                    <a href="{{ route('app.waitlist.index') }}" class="text-xs text-blue-700 hover:underline">View all</a>
                </div>
                <ul class="space-y-2 text-sm">
                    @forelse($pilots as $p)
                        <li class="flex justify-between gap-3">
                            <span class="min-w-0"><span class="text-gray-900">{{ $p->name }}</span><span class="block text-xs text-gray-500 truncate">{{ $p->company }}</span></span>
                            <span class="text-xs text-gray-400 whitespace-nowrap">{{ $p->created_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="text-gray-500">No pilot requests yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
