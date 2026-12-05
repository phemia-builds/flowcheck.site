<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreRfqRequest extends FormRequest
{
    public function authorize(): bool { return Auth::user()->can('create_rfqs'); }

    public function rules(): array
    {
        return [
            'title'               => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string'],
            'deadline'            => ['required', 'date', 'after:today'],
            'purchase_request_id' => ['nullable', 'uuid', \Illuminate\Validation\Rule::exists('purchase_requests', 'id')->where('organisation_id', Auth::user()->organisation_id)],
            'vendor_ids'          => ['required', 'array', 'min:1'],
            'vendor_ids.*'        => ['uuid', \Illuminate\Validation\Rule::exists('vendors', 'id')->where('organisation_id', Auth::user()->organisation_id)],
        ];
    }
}
