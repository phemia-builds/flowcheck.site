<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Pilot waitlist</h1>
            <p class="text-sm text-gray-500">{{ $signups->count() }} sign-ups &middot; {{ $signups->where('wants_demo', true)->count() }} want a demo</p>
        </div>
        <a href="{{ route('app.waitlist.index', ['export' => 1]) }}" class="px-4 py-2 border border-gray-300 text-sm text-gray-700 rounded-lg hover:bg-gray-50">Export CSV</a>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200"><tr>
                <th class="text-left px-4 py-3 font-medium text-gray-600">When</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Person</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Company</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Sector</th>
                <th class="text-left px-4 py-3 font-medium text-gray-600">Pain point</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($signups as $s)
                <tr class="align-top">
                    <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $s->created_at->format('d M H:i') }}</td>
                    <td class="px-4 py-3"><div class="font-medium text-gray-900">{{ $s->name }} @if($s->wants_demo)<span class="ml-1 rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-700">Demo</span>@endif</div>@if($s->preferred_demo_date)<div class="text-xs font-medium text-blue-700">Demo: {{ $s->preferred_demo_date->format('D j M Y') }}{{ $s->preferred_demo_time ? ' at ' . $s->preferred_demo_time : '' }}</div>@endif<div class="text-xs text-gray-500">{{ $s->role }}</div><div class="text-xs text-gray-500">{{ $s->email }} {{ $s->phone }}</div></td>
                    <td class="px-4 py-3 text-gray-700">{{ $s->company }}<div class="text-xs text-gray-500">{{ $s->company_size }}</div></td>
                    <td class="px-4 py-3 text-gray-700">{{ \App\Models\WaitlistSignup::SECTORS[$s->sector] ?? $s->sector }}</td>
                    <td class="px-4 py-3 text-gray-600 max-w-md">{{ $s->pain_point }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No sign-ups yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
