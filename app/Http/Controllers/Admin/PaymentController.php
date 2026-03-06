<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\LoanInstallment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CREATE FORM
    |--------------------------------------------------------------------------
    */

    public function create(Loan $loan)
    {
        $loan->load([
            'installments' => function ($q) {
                $q->orderBy('installment_number');
            }
        ]);

        return view('admin.loans.payment', compact('loan'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE PAYMENT
    |--------------------------------------------------------------------------
    */

    public function store(Request $request, Loan $loan)
    {
        $validated = $request->validate([
            'installment_id' => 'required|exists:loan_installments,id',
            'amount'         => 'required|numeric|min:1',
            'payment_method' => 'required|string',
        ]);

        try {

            DB::transaction(function () use ($validated, $loan) {

                $installment = LoanInstallment::lockForUpdate()
                    ->findOrFail($validated['installment_id']);

                /*
                |--------------------------------------------------------------------------
                | SECURITY CHECK
                |--------------------------------------------------------------------------
                */

                if ($installment->loan_id !== $loan->id) {
                    abort(403, 'Invalid loan reference.');
                }

                if ($installment->isPaid()) {
                    abort(400, 'Installment already paid.');
                }

                $remaining = $installment->getRemainingTotal();

                if ($validated['amount'] > $remaining) {
                    abort(400, 'Payment exceeds remaining balance.');
                }

                /*
                |--------------------------------------------------------------------------
                | CREATE PAYMENT RECORD (Audit Trail)
                |--------------------------------------------------------------------------
                */

                $payment = Payment::create([
                    'loan_id'            => $loan->id,
                    'loan_installment_id'=> $installment->id,
                    'amount'             => $validated['amount'],
                    'paid_at'            => now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | PROCESS PAYMENT (Atomic Allocation)
                |--------------------------------------------------------------------------
                */

                $payment->process();
            });

            return redirect()
                ->route('admin.loans.show', $loan->id)
                ->with('success', 'Payment recorded successfully.');

        } catch (\Exception $e) {

            return back()->withErrors($e->getMessage());
        }
    }
}