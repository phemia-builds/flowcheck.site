@php $v = $vendor ?? null; @endphp
<div class="bg-white rounded-lg shadow p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-1">Compliance &amp; Local Content</h3>
    <p class="text-xs text-gray-500 mb-4">Used for SI 68 of 2025 local-content reporting and supplier due diligence.</p>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Ownership category</label>
            <select name="ownership_category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                @foreach(\App\Models\Vendor::OWNERSHIP_CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected(old('ownership_category', $v?->ownership_category ?? 'local') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Zambian citizen shareholding (%)</label>
            <input type="number" name="citizen_ownership_pct" min="0" max="100" step="0.01" value="{{ old('citizen_ownership_pct', $v?->citizen_ownership_pct ?? 0) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Supply category</label>
            <select name="supplier_category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="core" @selected(old('supplier_category', $v?->supplier_category ?? 'core') === 'core')>Core goods &amp; services</option>
                <option value="non_core" @selected(old('supplier_category', $v?->supplier_category) === 'non_core')>Non-core (catering, security, haulage, cleaning…)</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Province</label>
            <select name="province" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                <option value="">—</option>
                @foreach(['Central','Copperbelt','Eastern','Luapula','Lusaka','Muchinga','Northern','North-Western','Southern','Western','Outside Zambia'] as $p)
                    <option value="{{ $p }}" @selected(old('province', $v?->province) === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">PACRA registration no.</label>
            <input type="text" name="pacra_number" value="{{ old('pacra_number', $v?->pacra_number) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">ZPPA registration no.</label>
            <input type="text" name="zppa_reg_number" value="{{ old('zppa_reg_number', $v?->zppa_reg_number) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">NCC grade (contractors)</label>
            <input type="text" name="ncc_grade" placeholder="e.g. 4B" value="{{ old('ncc_grade', $v?->ncc_grade) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
    </div>
</div>
