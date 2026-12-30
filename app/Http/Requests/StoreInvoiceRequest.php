<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Invoice::class);
    }

    public function rules(): array
    {
        return [
            'vendor_id' => ['required', 'uuid', \Illuminate\Validation\Rule::exists('vendors', 'id')->where('organisation_id', $this->user()->organisation_id)],
            'purchase_order_id' => ['nullable', 'uuid', \Illuminate\Validation\Rule::exists('purchase_orders', 'id')->where('organisation_id', $this->user()->organisation_id)],
            'invoice_number' => 'required|string|max:70',
            'smart_invoice_mark_id' => 'nullable|string|max:100',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'total_amount' => 'required|numeric|min:0.01',
            'file' => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:10240',
        ];
    }
}
