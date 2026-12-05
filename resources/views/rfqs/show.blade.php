<x-app-layout>
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('app.rfqs.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← RFQs</a>
            <h1 class="text-2xl font-semibold text-gray-900 mt-1">{{ $rfq->rfq_number }}</h1>
        </div>
        <div class="flex gap-3">
            @if($rfq->status === 'sent')
                @can('close_rfqs')
                <form method="POST" action="{{ route('app.rfqs.close', $rfq) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 border border-gray-300 text-sm text-gray-700 rounded-lg hover:bg-gray-50">Close RFQ</button>
                </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">Status</span><div class="mt-1">@include('components.status-badge', ['status' => $rfq->status])</div></div>
                    <div><span class="text-gray-500">Deadline</span><p class="font-medium text-gray-900 mt-1">{{ $rfq->deadline->format('d M Y H:i') }}</p></div>
                    @if($rfq->purchaseRequest)
                    <div><span class="text-gray-500">Linked PR</span><a href="{{ route('app.purchase-requests.show', $rfq->purchaseRequest) }}" class="font-medium text-blue-700 mt-1 block hover:underline">{{ $rfq->purchaseRequest->pr_number }}</a></div>
                    @endif
                    <div><span class="text-gray-500">Created By</span><p class="font-medium text-gray-900 mt-1">{{ $rfq->createdBy->name }}</p></div>
                    @if($rfq->description)
                    <div class="col-span-2"><span class="text-gray-500">Description</span><p class="mt-1 text-gray-900">{{ $rfq->description }}</p></div>
                    @endif
                </div>
            </div>

            {{-- Quote comparison --}}
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-900">Quote Comparison</h2>
                    <p class="text-xs text-gray-500 mt-1">Ranked by evaluated price. Non-local bids are loaded by {{ rtrim(rtrim(number_format($margin, 2), '0'), '.') }}% (SI 68 margin of preference) for evaluation only; the PO uses the quoted price.</p>
                </div>
                <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50"><tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendor</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quoted (ZMW)</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Evaluated (ZMW)</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Valid until</th>
                        <th class="px-4 py-3"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($ranked as $i => $quote)
                        <tr class="{{ $quote->is_awarded ? 'bg-green-50' : ($i === 0 ? 'bg-blue-50/40' : '') }}">
                            <td class="px-4 py-3 text-gray-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('app.vendors.show', $quote->vendor) }}" class="font-medium text-gray-900 hover:underline">{{ $quote->vendor->name }}</a>
                                <div class="mt-0.5 flex flex-wrap gap-1">
                                    @if($quote->is_local)
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Local &middot; {{ $quote->vendor->ownership_label }}</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">{{ $quote->vendor->ownership_label }}</span>
                                    @endif
                                    @if((float) $quote->total_amount === (float) $lowestRaw)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Lowest price</span>
                                    @endif
                                    @if($quote->is_awarded)
                                        <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Awarded</span>
                                    @endif
                                </div>
                                @if($quote->notes)<p class="text-xs text-gray-500 mt-1">{{ $quote->notes }}</p>@endif
                            </td>
                            <td class="px-4 py-3 text-right">{{ number_format($quote->total_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $i === 0 ? 'text-blue-800' : 'text-gray-900' }}">{{ number_format($quote->evaluated_amount, 2) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $quote->validity_date?->format('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($rfq->status === 'closed')
                                @can('create_purchase_orders')
                                <form method="POST" action="{{ route('app.rfqs.select-quote', [$rfq, $quote]) }}" onsubmit="return confirm('Award to {{ addslashes($quote->vendor->name) }} and create a draft PO?')">
                                    @csrf
                                    <button type="submit" class="text-xs px-3 py-1 {{ $i === 0 ? 'bg-blue-700 hover:bg-blue-800 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50' }} rounded">Award &amp; create PO</button>
                                </form>
                                @endcan
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-6 text-center text-sm text-gray-500">No quotes recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                @if($ranked->count() > 1 && $ranked->first()->is_local && (float) $ranked->first()->total_amount !== (float) $lowestRaw)
                    <div class="mx-6 mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        A Zambian supplier ranks first after the local-content preference, despite quoting ZMW {{ number_format($ranked->first()->total_amount - $lowestRaw, 0) }} more than the lowest bid.
                    </div>
                @endif
                @if($rfq->status === 'sent')
                    <p class="px-6 pb-4 text-xs text-gray-500">Close the RFQ once the deadline passes to award a quote.</p>
                @endif

                @if(in_array($rfq->status, ['sent', 'closed']) && $pendingVendors->isNotEmpty())
                @can('create_rfqs')
                <form method="POST" action="{{ route('app.rfqs.quotes.store', $rfq) }}" class="p-6 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-4"><p class="text-sm font-medium text-gray-900">Record a quote received</p><p class="text-xs text-gray-500">From email, WhatsApp or hand delivery.</p></div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Vendor</label>
                        <select name="vendor_id" required class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                            @foreach($pendingVendors as $v)<option value="{{ $v->id }}">{{ $v->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Total (ZMW)</label>
                        <input type="number" name="total_amount" step="0.01" min="0.01" required class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Valid until</label>
                        <input type="date" name="validity_date" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="text" name="notes" placeholder="Notes (lead time, delivery terms…)" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm">
                    </div>
                    <div><button type="submit" class="w-full px-4 py-2 bg-blue-700 text-white text-sm font-medium rounded-lg hover:bg-blue-800">Save quote</button></div>
                </form>
                @endcan
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <p class="text-sm font-medium text-gray-700 mb-3">Invited Vendors ({{ $rfq->vendors->count() }})</p>
                <div class="space-y-2">
                    @foreach($rfq->vendors as $vendor)
                    <div class="flex justify-between text-sm"><span class="text-gray-900">{{ $vendor->name }}</span><span class="text-xs {{ $vendor->pivot->responded_at ? 'text-green-700' : 'text-gray-400' }}">{{ $vendor->pivot->responded_at ? 'Quoted' : 'Awaiting' }}</span></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
