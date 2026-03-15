<?php

namespace App\Http\Requests;

use App\Models\Savings;
use Illuminate\Foundation\Http\FormRequest;

class WithdrawSavingRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'type'        => ['required', 'in:wajib,sukarela'], // pokok tidak bisa ditarik
            'amount'      => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis simpanan wajib dipilih.',
            'type.in'       => 'Simpanan Pokok tidak dapat ditarik.',
            'amount.min'    => 'Nominal minimal Rp 1.',
        ];
    }
}