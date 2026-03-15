<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST — DataTable semua pinjaman
    |--------------------------------------------------------------------------
    */
    public function list(Request $request): JsonResponse
    {
        try {
            $query = Loan::with('user:id,name,email')
                ->orderBy('created_at', 'desc');

            // Filter status
            if ($status = $request->get('status')) {
                $query->where('status', $status);
            }

            // Search by anggota name/email
            if ($search = $request->get('search')) {
                $query->whereHas('user', fn($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                );
            }

            $loans = $query->paginate($request->get('per_page', 10));

            $items = $loans->map(fn($loan) => [
                'id'           => $loan->id,
                'anggota'      => $loan->user?->name  ?? '-',
                'email'        => $loan->user?->email ?? '-',
                'user_id'      => $loan->user_id,
                'principal'    => (float) $loan->principal,
                'interest_rate'=> $loan->interest_rate,
                'tenor'        => $loan->tenor_months . ' bln',
                'total_payable'=> (float) $loan->total_payable,
                'remaining'    => (float) ($loan->remaining_principal + $loan->remaining_interest),
                'status'       => $loan->status,
                'approved_at'  => $loan->approved_at?->format('d M Y') ?? '-',
                'created_at'   => $loan->created_at?->format('d M Y'),
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $loans->total(),
                'current_page' => $loans->currentPage(),
                'last_page'    => $loans->lastPage(),
                'per_page'     => $loans->perPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INSTALLMENTS — Jadwal angsuran per pinjaman
    |--------------------------------------------------------------------------
    */
    public function installments(Loan $pinjaman): JsonResponse
    {
        try {
            $installments = $pinjaman->installments()
                ->orderBy('installment_number')
                ->get()
                ->map(fn($inst) => [
                    'id'               => $inst->id,
                    'no'               => $inst->installment_number,
                    'due_date'         => $inst->due_date?->format('d M Y'),
                    'principal_amount' => (float) $inst->principal_amount,
                    'interest_amount'  => (float) $inst->interest_amount,
                    'total_amount'     => (float) $inst->total_amount,
                    'paid_principal'   => (float) $inst->paid_principal,
                    'paid_interest'    => (float) $inst->paid_interest,
                    'penalty_amount'   => (float) $inst->penalty_amount,
                    'remaining'        => (float) $inst->getRemainingTotal(),
                    'status'           => $inst->status,
                    'paid_at'          => $inst->paid_at?->format('d M Y') ?? null,
                ]);

            return response()->json(['success' => true, 'data' => $installments]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PAYMENTS — Riwayat pembayaran per pinjaman
    |--------------------------------------------------------------------------
    */
    public function payments(Loan $pinjaman, Request $request): JsonResponse
    {
        try {
            $payments = $pinjaman->payments()
                ->orderBy('payment_date', 'desc')
                ->paginate($request->get('per_page', 10));

            $items = $payments->map(fn($p) => [
                'id'           => $p->id,
                'amount'       => (float) $p->amount,
                'payment_type' => $p->payment_type,
                'payment_date' => $p->payment_date instanceof \Carbon\Carbon
                    ? $p->payment_date->format('d M Y')
                    : \Carbon\Carbon::parse($p->payment_date)->format('d M Y'),
                'processed_by' => $p->processed_by ?? '-',
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $payments->total(),
                'current_page' => $payments->currentPage(),
                'last_page'    => $payments->lastPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MEMBERS — Daftar anggota untuk dropdown form buat pinjaman
    |--------------------------------------------------------------------------
    */
    public function members(Request $request): JsonResponse
    {
        try {
            $members = User::where('role', 'member')
                ->where('is_active', true)
                ->when($request->get('search'), fn($q, $s) =>
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('email', 'like', "%{$s}%")
                )
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'email']);

            return response()->json([
                'success' => true,
                'data'    => $members->map(fn($u) => [
                    'id'    => $u->id,
                    'name'  => $u->name,
                    'email' => $u->email,
                    'label' => "{$u->name} ({$u->email})",
                ]),
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    private function err(\Throwable $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan server.',
        ], 500);
    }
}