<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $invoice->internal_invoice_number }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">Vendor: {{ $invoice->vendor->name }}</p>
            </div>
            <div class="flex gap-2">
                @can('approve', $invoice)
                    @if($invoice->status === 'matched')
                    <form method="POST" action="{{ route('app.invoices.approve', $invoice) }}">
                        @csrf
                        @if(!$invoice->smart_invoice_mark_id)
                            <label class="mr-2 text-xs text-gray-600"><input type="checkbox" name="without_mark_id" value="1"> Approve without claiming VAT</label>
                        @endif
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 text-sm">Approve for Payment</button>
                    </form>
                    @endif
                @endcan
                @if($invoice->status === 'approved_for_payment' && auth()->user()->hasAnyRole(['cfo', 'finance_officer', 'org_admin']))
                    <form method="POST" action="{{ route('app.invoices.paid', $invoice) }}">
                        @csrf
                        <button type="submit" class="bg-blue-700 text-white px-4 py-2 rounded-lg hover:bg-blue-800 text-sm">Mark as Paid</button>
                    </form>
                @endif
                @if($invoice->purchaseOrder && !in_array($invoice->status, ['approved_for_payment', 'paid']))
                    <form method="POST" action="{{ route('app.invoices.rematch', $invoice) }}">
                        @csrf
                        <button type="submit" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 text-sm">Re-run Match</button>
                    </form>
                @endif
                <a href="{{ route('app.invoices.index') }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 text-sm">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">

        {{-- Status Bar --}}
        @if($invoice->smart_invoice_mark_id)
        <p class="mb-4 text-sm text-gray-600">Smart Invoice Mark ID: <strong>{{ $invoice->smart_invoice_mark_id }}</strong></p>
    @else
        <form method="POST" action="{{ route('app.invoices.mark-id', $invoice) }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            @csrf
            <span>No Smart Invoice Mark ID. If the supplier charges VAT, ask for a Smart Invoice before paying.</span>
            <input type="text" name="smart_invoice_mark_id" required maxlength="100" placeholder="Mark ID" class="rounded border border-gray-300 px-2 py-1">
            <button type="submit" class="rounded bg-amber-600 px-3 py-1 text-white">Save</button>
        </form>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-gray-500 uppercase font-medium">Invoice Status</p>
                <span class="mt-1 inline-block px-2 py-1 rounded-full text-sm font-semibold
                    @if($invoice->status === 'paid') bg-green-100 text-green-800
                    @elseif($invoice->status === 'approved_for_payment') bg-blue-100 text-blue-800
                    @elseif($invoice->status === 'disputed') bg-red-100 text-red-800
                    @else bg-gray-100 text-gray-700
                    @endif">
                    {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}
                </span>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-gray-500 uppercase font-medium">3-Way Match</p>
                <span class="mt-1 inline-block px-2 py-1 rounded-full text-sm font-semibold
                    @if($invoice->matching_status === 'matched') bg-green-100 text-green-800
                    @elseif($invoice->matching_status === 'failed') bg-red-100 text-red-800
                    @elseif($invoice->matching_status === 'partial') bg-yellow-100 text-yellow-800
                    @else bg-gray-100 text-gray-600
                    @endif">
                    {{ ucfirst($invoice->matching_status) }}
                </span>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Amount</p>
                <p class="mt-1 text-lg font-bold text-gray-900">ZMW {{ number_format($invoice->total_amount, 2) }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-xs text-gray-500 uppercase font-medium">Due Date</p>
                <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '-' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Invoice Details --}}
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Invoice Details</h3>
                <dl class="space-y-3">
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Internal Reference</dt>
                        <dd class="text-sm font-medium text-gray-900">{{ $invoice->internal_invoice_number }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Vendor Invoice #</dt>
                        <dd class="text-sm text-gray-900">{{ $invoice->invoice_number ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Vendor</dt>
                        <dd class="text-sm text-gray-900">
                            <a href="{{ route('app.vendors.show', $invoice->vendor) }}" class="text-blue-600 hover:underline">
                                {{ $invoice->vendor->name }}
                            </a>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Linked PO</dt>
                        <dd class="text-sm text-gray-900">{{ $invoice->purchaseOrder?->po_number ?? 'None' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Invoice Date</dt>
                        <dd class="text-sm text-gray-900">{{ $invoice->invoice_date ? $invoice->invoice_date->format('d M Y') : '-' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-sm text-gray-500">Due Date</dt>
                        <dd class="text-sm text-gray-900">{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '-' }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-3 mt-3">
                        <dt class="text-sm font-semibold text-gray-700">Total Amount</dt>
                        <dd class="text-sm font-bold text-gray-900">ZMW {{ number_format($invoice->total_amount, 2) }}</dd>
                    </div>
                </dl>

                @if($invoice->file_path)
                    <div class="mt-4 pt-4 border-t">
                        <a href="{{ route('app.invoices.file', $invoice) }}"
                            class="inline-flex items-center gap-1 text-blue-600 hover:underline text-sm">
                            View Invoice Document &rarr;
                        </a>
                    </div>
                @endif
            </div>

            {{-- 3-Way Matching Results --}}
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-1">3-Way Match</h3>
                <p class="text-xs text-gray-500 mb-4">Purchase Order &middot; Goods Received &middot; Invoice</p>

                @if($summary)
                    <div class="grid grid-cols-3 gap-3 mb-4">
                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">PO value</p>
                            <p class="text-sm font-semibold text-gray-900">ZMW {{ number_format($summary['po_total'], 2) }}</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3">
                            <p class="text-xs text-gray-500">Goods received</p>
                            <p class="text-sm font-semibold text-gray-900">ZMW {{ number_format($summary['received_value'], 2) }}</p>
                        </div>
                        <div class="rounded-lg p-3 {{ $invoice->matching_status === 'matched' ? 'bg-green-50' : ($invoice->matching_status === 'failed' ? 'bg-red-50' : 'bg-gray-50') }}">
                            <p class="text-xs text-gray-500">Invoiced</p>
                            <p class="text-sm font-semibold text-gray-900">ZMW {{ number_format($summary['invoice_total'], 2) }}</p>
                        </div>
                    </div>
                    @if($summary['variance_pct'] !== null)
                        <p class="text-sm mb-4 {{ $invoice->matching_status === 'matched' ? 'text-green-700' : 'text-red-700' }}">
                            @if($invoice->matching_status === 'matched')
                                Matched: invoice is within ±{{ number_format($summary['tolerance_pct'], 1) }}% of the value received.
                            @else
                                Variance of ZMW {{ number_format($summary['variance'], 2) }} ({{ sprintf('%+.1f', $summary['variance_pct']) }}%) against goods received. Tolerance is ±{{ number_format($summary['tolerance_pct'], 1) }}%. Hold payment until resolved.
                            @endif
                        </p>
                    @else
                        <p class="text-sm mb-4 text-amber-700">No goods received yet. Matching will re-run automatically when a GRN is recorded.</p>
                    @endif

                    @if($invoice->matchingResults->isNotEmpty())
                    <table class="w-full text-xs">
                        <thead><tr class="text-gray-500 uppercase">
                            <th class="text-left pb-2">Line</th>
                            <th class="text-right pb-2">Ordered</th>
                            <th class="text-right pb-2">Received</th>
                            <th class="text-right pb-2">PO price</th>
                            <th class="text-center pb-2">Check</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                        @foreach($invoice->matchingResults as $result)
                            <tr>
                                <td class="py-2 pr-2 text-gray-700">{{ $result->notes }}</td>
                                <td class="py-2 text-right">{{ rtrim(rtrim(number_format($result->qty_ordered, 2), '0'), '.') }}</td>
                                <td class="py-2 text-right {{ $result->qty_received < $result->qty_ordered ? 'text-amber-600' : '' }}">{{ rtrim(rtrim(number_format($result->qty_received, 2), '0'), '.') }}</td>
                                <td class="py-2 text-right">{{ number_format($result->price_po, 2) }}</td>
                                <td class="py-2 text-center {{ $result->qty_match && $result->price_match ? 'text-green-600' : 'text-red-600' }}">{{ $result->qty_match && $result->price_match ? '✓' : '✗' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    @endif
                @else
                    <div class="text-center py-6 text-sm text-gray-400">
                        <p>No PO linked, so 3-way matching does not apply.</p>
                        <p class="mt-1 text-xs">Link invoices to a Purchase Order so payment is only released for goods actually received.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
