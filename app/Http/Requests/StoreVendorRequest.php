<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vendor = $this->route('vendor');
        return $vendor
            ? $this->user()->can('update', $vendor)
            : $this->user()->can('create', \App\Models\Vendor::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'tax_pin' => 'nullable|string|max:50',
            'payment_terms' => 'nullable|string',
            'bank_details' => 'nullable|array',
            'bank_details.*' => 'nullable|string|max:100',
            'ownership_category' => 'required|in:citizen_owned,citizen_empowered,local,foreign',
            'citizen_ownership_pct' => 'nullable|numeric|min:0|max:100',
            'supplier_category' => 'required|in:core,non_core',
            'province' => 'nullable|string|max:50',
            'pacra_number' => 'nullable|string|max:50',
            'zppa_reg_number' => 'nullable|string|max:50',
            'ncc_grade' => 'nullable|string|max:10',
        ];
    }
}
