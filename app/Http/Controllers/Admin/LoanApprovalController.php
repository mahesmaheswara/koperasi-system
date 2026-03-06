<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;

class LoanApprovalController extends Controller
{
    protected LoanService $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    public function approve(Loan $loan): RedirectResponse
    {
        if ($loan->status !== Loan::STATUS_PENDING) {
            return back()->with('error', 'Loan tidak bisa di-approve.');
        }

        try {
            $this->loanService->approveLoan($loan->id, auth()->id());

            return redirect()
                ->route('admin.loans.show', $loan)
                ->with('success', 'Loan berhasil di-approve.');

        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }
    }
}