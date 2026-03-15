<?php

namespace App\Http\Requests;

use App\Models\Savings;
use Illuminate\Foundation\Http\FormRequest;

class AdjustSavingRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'type'        => ['required', 'in:' . implode(',', Savings::TYPES)],
            'direction'   => ['required', 'in:add,subtract'],
            'amount'      => ['required', 'numeric', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'        => 'Jenis simpanan wajib dipilih.',
            'direction.required'   => 'Jenis koreksi wajib dipilih.',
            'direction.in'         => 'Jenis koreksi tidak valid.',
            'amount.required'      => 'Nominal wajib diisi.',
            'amount.min'           => 'Nominal minimal Rp 1.',
            'description.required' => 'Alasan koreksi wajib diisi.',
        ];
    }
}