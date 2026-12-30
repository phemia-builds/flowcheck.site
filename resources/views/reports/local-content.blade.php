<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('app.reports.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Reports</a>
            <span class="text-gray-300">/</span>
            <h1 class="text-2xl font-semibold text-gray-900">Local Content (SI 68 of 2025)</h1>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 text-sm text-gray-700 rounded-lg hover:bg-gray-50">Export CSV</a>
    </div>

    <form method="GET" class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 mb-6 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">From</label>
            <input type="date" name="from" value="{{ $from }}" class="border border-gray-300 rounded px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">To</label>
            <input type="date" name="to" value="{{ $to }}" class="border border-gray-300 rounded px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-700 text-white text-sm rounded-lg hover:bg-blue-800">Filter</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <p class="text-xs font-medium text-gray-500 uppercase">Local content share</p>
            <p class="mt-2 text-3xl font-bold {{ $pct >= $target ? 'text-emerald-600' : 'text-amber-600' }}">{{ number_format($pct, 1) }}%</p>
            <p class="text-xs text-gray-500 mt-1">Target {{ number_format($target, 0) }}% of procurement spend</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <p class="text-xs font-medium text-gray-500 uppercase">Spend with local suppliers</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">ZMW {{ number_format($local, 0) }}</p>
            <p class="text-xs text-gray-500 mt-1">of ZMW {{ number_format($total, 0) }} committed</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <p class="text-xs font-medium text-gray-500 uppercase">Gap to target</p>
            @php $gap = max(0, $total * $target / 100 - $local); @endphp
            <p class="mt-2 text-2xl font-bold {{ $gap > 0 ? 'text-amber-600' : 'text-emerald-600' }}">ZMW {{ number_format($gap, 0) }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $gap > 0 ? 'more local spend needed to reach target' : 'target met for this period' }}</p>
        </div>
    </div>

    @if($attention->isNotEmpty())
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-5">
            <h3 class="text-sm font-semibold text-amber-900">Fix before you report ({{ $attention->count() }})</h3>
            <ul class="mt-2 space-y-1 text-sm text-amber-900">
                @foreach($attention as $a)
                    <li><a class="font-medium underline" href="{{ route('app.vendors.edit', $a['vendor']) }}">{{ $a['vendor']->name }}</a>: {{ $a['issues'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Spend by supplier ownership</h3>
            <div class="space-y-3">
                @foreach($byCategory as $c)
                <div>
                    <div class="flex justify-between text-sm"><span class="text-gray-700">{{ $c['label'] }}</span><span class="font-medium">ZMW {{ number_format($c['amount'], 0) }} &middot; {{ $c['pct'] }}%</span></div>
                    <div class="mt-1 h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full {{ in_array($c['key'], ['citizen_owned', 'citizen_empowered']) ? 'bg-emerald-500' : 'bg-gray-400' }}" style="width: {{ $c['pct'] }}%"></div></div>
                </div>
                @endforeach
            </div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Core vs non-core</h3>
            <p class="text-xs text-gray-500 mb-3">SI 68 reserves non-core goods and services for Zambian citizen-owned or citizen-empowered companies.</p>
            @foreach($split as $row)
            <div class="flex justify-between items-center py-2 border-t border-gray-100 text-sm">
                <span class="text-gray-700">{{ $row['label'] }}</span>
                <span class="text-right"><span class="font-medium">{{ $row['pct'] }}% local</span><br><span class="text-xs text-gray-500">ZMW {{ number_format($row['local'], 0) }} of {{ number_format($row['amount'], 0) }}</span></span>
            </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200"><tr>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Supplier</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Ownership</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Category</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">POs</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">Committed (ZMW)</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($vendors as $v)
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $v['vendor']?->name }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $v['vendor']?->isLocalContent() ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $v['vendor']?->ownership_label }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $v['vendor']?->supplier_category === 'non_core' ? 'Non-core' : 'Core' }}</td>
                    <td class="px-4 py-3 text-right">{{ $v['count'] }}</td>
                    <td class="px-4 py-3 text-right font-medium">{{ number_format($v['amount'], 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No committed spend in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
