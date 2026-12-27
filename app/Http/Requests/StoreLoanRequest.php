<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    /**
     * Authorize request
     */
    public function authorize(): bool
    {
        // Admin only (karena route ada di admin middleware)
        return auth()->check();
    }

    /**
     * Validation rules
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'exists:users,id'
            ],

            'principal' => [
                'required',
                'integer',
                'min:100000', // minimal pinjaman 100rb (ubah sesuai kebijakan)
                'max:100000000', // limit biar gak absurd
                'multiple_of:' . max((int) config('koperasi.loan.rounding_unit', 1000), 1),
            ],

            'interest_rate' => [
                'required',
                'numeric',
                'min:0',
                'max:100'
            ],

            'tenor_months' => [
                'required',
                'integer',
                'min:1',
                'max:60'
            ],
        ];
    }

    /**
     * Custom error messages
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Member wajib dipilih.',
            'user_id.exists'   => 'Member tidak ditemukan.',

            'principal.required' => 'Nominal pinjaman wajib diisi.',
            'principal.integer'  => 'Nominal harus berupa bilangan bulat (tanpa desimal).',
            'principal.multiple_of' => 'Nominal harus kelipatan Rp ' . number_format((int) config('koperasi.loan.rounding_unit', 1000), 0, ',', '.') . '.',
            'principal.min'      => 'Minimal pinjaman 100.000.',
            'principal.max'      => 'Nominal melebihi batas maksimal.',

            'interest_rate.required' => 'Bunga wajib diisi.',
            'interest_rate.numeric'  => 'Bunga harus berupa angka.',
            'interest_rate.min'      => 'Bunga tidak boleh negatif.',
            'interest_rate.max'      => 'Bunga terlalu besar.',

            'tenor_months.required' => 'Tenor wajib diisi.',
            'tenor_months.integer'  => 'Tenor harus berupa angka.',
            'tenor_months.min'      => 'Tenor minimal 1 bulan.',
            'tenor_months.max'      => 'Tenor maksimal 60 bulan.',
        ];
    }

    /**
     * Sanitized data (optional but clean)
     */
    public function validatedData(): array
    {
        $data = $this->validated();

        $data['principal']     = (int) $data['principal'];
        $data['tenor_months']  = (int) $data['tenor_months'];
        $data['interest_rate'] = round((float) $data['interest_rate'], 2);

        return $data;
    }
}