<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\Loan\RepaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly RepaymentService $repayment)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — bayar angsuran (otomatis ke angsuran tertua; jasa dulu, lalu pokok)
    |--------------------------------------------------------------------------
    */
    public function store(Request $request, Loan $pinjaman): JsonResponse
    {
        $data = $request->validate([
            'amount'         => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,transfer,debit,potong_gaji'],
        ]);

        try {
            $payment = $this->repayment->pay(
                loanId:      $pinjaman->id,
                amount:      (int) $data['amount'],
                method:      $data['payment_method'],
                processedBy: auth()->id(),
            );

            $loan = $pinjaman->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dicatat.',
                'data'    => [
                    'loan_id'             => $loan->id,
                    'payment_id'          => $payment->id,
                    'status'              => $loan->status,
                    'remaining_principal' => (int) $loan->remaining_principal,
                    'remaining_interest'  => (int) $loan->remaining_interest,
                    'remaining_total'     => $loan->getRemainingTotal(),
                ],
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal mencatat pembayaran.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW SETTLE — kutipan pelunasan sebelum dieksekusi
    |--------------------------------------------------------------------------
    */
    public function previewSettle(Loan $pinjaman): JsonResponse
    {
        try {
            $q = $this->repayment->quote($pinjaman);

            $statusById = $pinjaman->installments()->pluck('status', 'id');

            $unpaid = collect($q['installments'])->map(fn ($i) => [
                'no'        => $i['no'],
                'due_date'  => \Carbon\Carbon::parse($i['due_date'])->format('d M Y'),
                'remaining' => $i['principal'] + $i['interest'],
                'status'    => $statusById[$i['id']] ?? 'unpaid',
            ])->values();

            return response()->json([
                'success' => true,
                'data'    => [
                    'remaining_principal' => $q['principal'],
                    'remaining_interest'  => $q['interest_gross'],
                    'discount'            => $q['discount'],
                    'interest_net'        => $q['interest_net'],
                    'total_penalty'       => $q['penalty'],
                    'rounding'            => $q['rounding'],
                    'grand_total'         => $q['total'],
                    'unpaid_count'        => $unpaid->count(),
                    'unpaid_installments' => $unpaid,
                ],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal memuat pratinjau pelunasan.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SETTLE — eksekusi pelunasan sekaligus
    |--------------------------------------------------------------------------
    */
    public function settle(Request $request, Loan $pinjaman): JsonResponse
    {
        $data = $request->validate([
            'expected_total' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $result = $this->repayment->settle(
                loanId:        $pinjaman->id,
                processedBy:   auth()->id(),
                expectedTotal: isset($data['expected_total']) ? (int) $data['expected_total'] : null,
            );

            return response()->json([
                'success' => true,
                'message' => 'Pinjaman berhasil dilunaskan sekaligus.',
                'data'    => [
                    'loan_id'       => $result['loan']->id,
                    'status'        => $result['loan']->status,
                    'total_paid'    => $result['quote']['total'],
                    'discount'      => $result['quote']['discount'],
                    'rounding'      => $result['quote']['rounding'],
                    'total_penalty' => $result['quote']['penalty'],
                ],
            ]);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal melunaskan pinjaman.',
            ], 500);
        }
    }
}
