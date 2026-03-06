<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {

            $loan = $this->route('loan');

            if (!$loan->isPending()) {
                $validator->errors()->add(
                    'loan',
                    'Loan tidak bisa di-approve karena status bukan pending.'
                );
            }

            if ($loan->approved_at !== null) {
                $validator->errors()->add(
                    'loan',
                    'Loan sudah pernah di-approve.'
                );
            }
        });
    }
}