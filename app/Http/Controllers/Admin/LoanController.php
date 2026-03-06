<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\LoanService;
use App\Services\PaymentService;
use App\Services\CreditScoreService;

class LoanController extends Controller
{
    protected LoanService $loanService;
    protected PaymentService $paymentService;
    protected CreditScoreService $creditService;

    public function __construct(
        LoanService $loanService,
        PaymentService $paymentService,
        CreditScoreService $creditService
    ) {
        $this->loanService   = $loanService;
        $this->paymentService = $paymentService;
        $this->creditService = $creditService;
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Loan::with('user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $loans = $query->paginate(15);

        return view('admin.loans.index', compact('loans'));
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */

    public function show(Loan $loan)
    {
        $loan->load([
            'user',
            'payments',
            'installments'
        ]);

        return view('admin.loans.show', compact('loan'));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $users = User::all();
        return view('admin.loans.create', compact('users'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id'       => 'required|exists:users,id',
            'principal'     => 'required|numeric|min:10000',
            'tenor_months'  => 'required|integer|min:1|max:60',
            'interest_rate' => 'required|numeric|min:0',
        ]);

        try {

            return DB::transaction(function () use ($validated) {

                // Active loan limit (9)
                $activeCount = Loan::where('user_id', $validated['user_id'])
                    ->whereIn('status', [
                        Loan::STATUS_ACTIVE,
                        Loan::STATUS_OVERDUE
                    ])
                    ->count();

                if ($activeCount >= 9) {
                    throw new \Exception('User sudah memiliki 9 pinjaman aktif.');
                }

                $loan = $this->loanService->createLoan(
                    $validated['user_id'],
                    $validated['principal'],
                    $validated['interest_rate'],
                    $validated['tenor_months']
                );

                return redirect()
                    ->route('admin.loans.show', $loan->id)
                    ->with('success', 'Loan berhasil dibuat.');
            });

        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVE
    |--------------------------------------------------------------------------
    */

    public function approve(Loan $loan)
    {
        try {

            return DB::transaction(function () use ($loan) {

                if ($loan->user->credit_score < 50) {
                    throw new \Exception('Credit score di bawah batas minimal.');
                }

                $activeCount = Loan::where('user_id', $loan->user_id)
                    ->whereIn('status', [
                        Loan::STATUS_ACTIVE,
                        Loan::STATUS_OVERDUE
                    ])
                    ->count();

                if ($activeCount >= 9) {
                    throw new \Exception('User sudah memiliki 9 pinjaman aktif.');
                }

                $this->loanService->approveLoan($loan);

                return back()->with('success', 'Loan berhasil diapprove.');
            });

        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RECORD PAYMENT
    |--------------------------------------------------------------------------
    */

    public function pay(Request $request, Loan $loan)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);

        try {

            return DB::transaction(function () use ($loan, $validated) {

                $this->paymentService->recordPayment(
                    $loan,
                    $validated['amount']
                );

                return back()->with('success', 'Pembayaran berhasil dicatat.');
            });

        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EARLY SETTLEMENT
    |--------------------------------------------------------------------------
    */

    public function settle(Loan $loan)
    {
        try {

            return DB::transaction(function () use ($loan) {

                $this->loanService->acceleratePayment($loan);

                return back()->with('success', 'Pinjaman berhasil dilunasi.');
            });

        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT
    |--------------------------------------------------------------------------
    */

    public function print(Loan $loan)
    {
        return view('admin.loans.print', compact('loan'));
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy(Loan $loan)
    {
        // Optional guard: prevent deleting active loans
        if (!$loan->isPending()) {
            return back()->withErrors('Loan tidak bisa dihapus selain status pending.');
        }

        $loan->delete();

        return redirect()
            ->route('admin.loans.index')
            ->with('success', 'Loan deleted successfully.');
    }
}