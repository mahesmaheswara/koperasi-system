<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | STORE — Pembayaran angsuran (otomatis multi-angsuran via accelerate)
    |--------------------------------------------------------------------------
    */
    public function store(Request $request, Loan $pinjaman): JsonResponse
    {
        $request->validate([
            'amount'         => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
        ]);

        if (!$pinjaman->isActive() && !$pinjaman->isOverdue()) {
            return response()->json([
                'success' => false,
                'message' => 'Pinjaman tidak dalam status aktif atau overdue.',
            ], 422);
        }

        try {
            $amount         = (float) $request->amount;
            $totalRemaining = round((float)$pinjaman->remaining_principal + (float)$pinjaman->remaining_interest, 2);

            if ($amount > $totalRemaining) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nominal melebihi total sisa tagihan (Rp '.number_format($totalRemaining, 0, ',', '.').').',
                ], 422);
            }

            // acceleratePayment otomatis alokasi ke angsuran berurutan
            // — bisa bayar lebih dari 1 angsuran sekaligus
            $loan = LoanService::acceleratePayment(
                loanId:     $pinjaman->id,
                amountPaid: $amount,
                paidAt:     Carbon::now(),
            );

            // Catat payment record
            Payment::create([
                'loan_id'      => $pinjaman->id,
                'user_id'      => $pinjaman->user_id,
                'payment_type' => 'installment',
                'amount'       => $amount,
                'payment_date' => now()->toDateString(),
                'paid_at'      => now(),
                'processed_by' => auth()->id(),
            ]);

            $loan->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil dicatat.',
                'data'    => [
                    'loan_id'             => $loan->id,
                    'status'              => $loan->status,
                    'remaining_principal' => (float) $loan->remaining_principal,
                    'remaining_interest'  => (float) $loan->remaining_interest,
                    'remaining_total'     => round((float)$loan->remaining_principal + (float)$loan->remaining_interest, 2),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal mencatat pembayaran.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW SETTLE — Hitung total pelunasan sebelum eksekusi
    |--------------------------------------------------------------------------
    */
    public function previewSettle(Loan $pinjaman): JsonResponse
    {
        try {
            $remainingPrincipal = (float) $pinjaman->remaining_principal;
            $remainingInterest  = (float) $pinjaman->remaining_interest;
            $totalPenalty       = (float) $pinjaman->installments()->sum('penalty_amount');

            $unpaid = $pinjaman->installments()
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->orderBy('installment_number')
                ->get()
                ->map(fn($i) => [
                    'no'        => $i->installment_number,
                    'due_date'  => $i->due_date?->format('d M Y'),
                    'remaining' => (float) $i->getRemainingTotal(),
                    'status'    => $i->status,
                ]);

            return response()->json([
                'success' => true,
                'data'    => [
                    'remaining_principal' => $remainingPrincipal,
                    'remaining_interest'  => $remainingInterest,
                    'total_penalty'       => $totalPenalty,
                    'grand_total'         => round($remainingPrincipal + $remainingInterest + $totalPenalty, 2),
                    'unpaid_count'        => $unpaid->count(),
                    'unpaid_installments' => $unpaid,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success'=>false,'message'=>$e->getMessage()], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SETTLE — Eksekusi pelunasan sekaligus
    |--------------------------------------------------------------------------
    */
    public function settle(Request $request, Loan $pinjaman): JsonResponse
    {
        if (!$pinjaman->isActive() && !$pinjaman->isOverdue()) {
            return response()->json([
                'success' => false,
                'message' => 'Pinjaman tidak dalam status aktif atau overdue.',
            ], 422);
        }

        try {
            $remainingPrincipal = (float) $pinjaman->remaining_principal;
            $remainingInterest  = (float) $pinjaman->remaining_interest;
            $totalPenalty       = (float) $pinjaman->installments()->sum('penalty_amount');
            $grandTotal         = round($remainingPrincipal + $remainingInterest + $totalPenalty, 2);

            DB::transaction(function () use ($pinjaman, $grandTotal) {
                $now = Carbon::now();

                // Lunaskan semua angsuran yang belum lunas
                $pinjaman->installments()
                    ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                    ->get()
                    ->each(fn($inst) => $inst->update([
                        'paid_principal' => $inst->principal_amount,
                        'paid_interest'  => $inst->interest_amount,
                        'status'         => LoanInstallment::STATUS_PAID,
                        'paid_at'        => $now,
                    ]));

                // Update loan — tidak pakai completed_at (kolom tidak ada)
                $pinjaman->update([
                    'remaining_principal' => 0,
                    'remaining_interest'  => 0,
                    'status'              => Loan::STATUS_COMPLETED,
                ]);

                // Catat payment sebagai early_settlement
                Payment::create([
                    'loan_id'      => $pinjaman->id,
                    'user_id'      => $pinjaman->user_id,
                    'payment_type' => 'early_settlement',
                    'amount'       => $grandTotal,
                    'payment_date' => now()->toDateString(),
                    'paid_at'      => now(),
                    'processed_by' => auth()->id(),
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pinjaman berhasil dilunaskan sekaligus.',
                'data'    => [
                    'loan_id'       => $pinjaman->id,
                    'status'        => 'completed',
                    'total_paid'    => $grandTotal,
                    'total_penalty' => $totalPenalty,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal melunaskan pinjaman.',
            ], 500);
        }
    }
}