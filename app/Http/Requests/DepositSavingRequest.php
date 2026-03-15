<?php

namespace App\Http\Requests;

use App\Models\Savings;
use Illuminate\Foundation\Http\FormRequest;

class DepositSavingRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'type'        => ['required', 'in:' . implode(',', Savings::TYPES)],
            'amount'      => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'   => 'Jenis simpanan wajib dipilih.',
            'type.in'         => 'Jenis simpanan tidak valid.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.numeric'  => 'Nominal harus berupa angka.',
            'amount.min'      => 'Nominal minimal Rp 1.',
        ];
    }
}