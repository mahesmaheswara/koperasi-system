<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Authorize
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Rules
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:1',
            ],
            'payment_method' => [
                'required',
                'string',
                'max:50',
            ],
        ];
    }

    /**
     * After validation
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {

            $installment = $this->route('installment');

            if (!$installment) {
                return;
            }

            // Tidak boleh bayar installment lunas
            if ($installment->isPaid()) {
                $validator->errors()->add(
                    'installment',
                    'Installment ini sudah lunas.'
                );
            }

            // Loan harus aktif
            if (!$installment->loan->isActive() && 
                !$installment->loan->isOverdue()) {

                $validator->errors()->add(
                    'loan',
                    'Loan tidak dalam status aktif.'
                );
            }

            $remaining = $installment->getRemainingTotal();

            // Tidak boleh overpay
            if ($this->amount > $remaining) {
                $validator->errors()->add(
                    'amount',
                    'Nominal melebihi sisa tagihan.'
                );
            }
        });
    }

    /**
     * Custom messages
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.numeric'  => 'Nominal harus berupa angka.',
            'amount.min'      => 'Nominal minimal 1.',

            'payment_method.required' => 'Metode pembayaran wajib diisi.',
            'payment_method.string'   => 'Metode pembayaran tidak valid.',
            'payment_method.max'      => 'Metode pembayaran terlalu panjang.',
        ];
    }

    /**
     * Sanitized Data
     */
    public function validatedData(): array
    {
        $data = $this->validated();

        $data['amount'] = round($data['amount'], 2);

        return $data;
    }
}