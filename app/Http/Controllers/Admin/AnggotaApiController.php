<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnggotaApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST — DataTable anggota
    |--------------------------------------------------------------------------
    */
    public function list(Request $request): JsonResponse
    {
        try {
            $query = User::where('role', 'member')
                ->with(['savings', 'creditScore'])
                ->withCount([
                    'loans',
                    'loans as active_loans_count' => fn($q) => $q->whereIn('status', ['active', 'overdue']),
                ]);

            if ($search = $request->get('search')) {
                $query->where(fn($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                );
            }

            if ($status = $request->get('status')) {
                $statusMap = ['aktif' => 'active', 'pending' => 'pending', 'ditolak' => 'rejected'];
                if (isset($statusMap[$status])) {
                    $query->where('status', $statusMap[$status]);
                }
            }

            $perPage = $request->get('per_page', 10);
            $anggota = $query->orderBy('name')->paginate($perPage);

            $items = $anggota->map(function ($u) {
                // savings sekarang hasMany — ambil total saldo dari semua type
                $totalSaldo = $u->savings->sum('balance');

                return [
                    'id'            => $u->id,
                    'name'          => $u->name,
                    'email'         => $u->email,
                    'status'        => $u->status ?? 'active',
                    'is_active'     => (bool) $u->is_active,
                    'saldo'         => (float) $totalSaldo,
                    'loans_count'   => $u->loans_count,
                    'active_loans'  => $u->active_loans_count,
                    'credit_score'  => $u->creditScore?->score  ?? '-',
                    'credit_status' => $u->creditScore?->status ?? '-',
                    'created_at'    => $u->created_at?->format('d M Y'),
                ];
            });

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $anggota->total(),
                'current_page' => $anggota->currentPage(),
                'last_page'    => $anggota->lastPage(),
                'per_page'     => $anggota->perPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Detail data anggota
    |--------------------------------------------------------------------------
    */
    public function show(User $anggota): JsonResponse
    {
        try {
            $anggota->load(['savings', 'creditScore', 'loans']);

            $totalSaldo = $anggota->savings->sum('balance');

            return response()->json([
                'success' => true,
                'data'    => [
                    'id'            => $anggota->id,
                    'name'          => $anggota->name,
                    'email'         => $anggota->email,
                    'is_active'     => (bool) $anggota->is_active,
                    'role'          => $anggota->role,
                    'saldo'         => (float) $totalSaldo,
                    'credit_score'  => $anggota->creditScore?->score  ?? 100,
                    'credit_status' => $anggota->creditScore?->status ?? 'good',
                    'loans_total'   => $anggota->loans->count(),
                    'loans_active'  => $anggota->loans->whereIn('status', ['active', 'overdue'])->count(),
                    'created_at'    => $anggota->created_at?->format('d M Y'),
                ],
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LOANS — Riwayat pinjaman anggota
    |--------------------------------------------------------------------------
    */
    public function loans(User $anggota, Request $request): JsonResponse
    {
        try {
            $query = $anggota->loans()->orderBy('created_at', 'desc');

            if ($status = $request->get('status')) {
                $query->where('status', $status);
            }

            $loans = $query->paginate($request->get('per_page', 10));

            $items = $loans->map(fn($loan) => [
                'id'          => $loan->id,
                'principal'   => (float) $loan->principal,
                'interest'    => $loan->interest_rate . '%',
                'tenor'       => $loan->tenor_months . ' bln',
                'remaining'   => (float) ($loan->remaining_principal + $loan->remaining_interest),
                'status'      => $loan->status,
                'approved_at' => $loan->approved_at?->format('d M Y') ?? '-',
                'created_at'  => $loan->created_at?->format('d M Y'),
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $loans->total(),
                'current_page' => $loans->currentPage(),
                'last_page'    => $loans->lastPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SAVING TRANSACTIONS — Riwayat transaksi simpanan
    |--------------------------------------------------------------------------
    */
    public function savingTransactions(User $anggota, Request $request): JsonResponse
    {
        try {
            $transactions = SavingTransaction::where('user_id', $anggota->id)
                ->orderBy('created_at', 'desc')
                ->paginate($request->get('per_page', 10));

            $items = $transactions->map(fn($t) => [
                'id'          => $t->id,
                'type'        => $t->type,
                'amount'      => (float) $t->amount,
                'description' => $t->description ?? '-',
                'created_at'  => $t->created_at?->format('d M Y'),
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $transactions->total(),
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->errorResponse($e);
        }
    }

    private function errorResponse(\Throwable $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan server.',
        ], 500);
    }
}