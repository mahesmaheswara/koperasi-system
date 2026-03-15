<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Models\User;
use App\Services\SavingProfitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimpananApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LIST — DataTable semua simpanan anggota
    |--------------------------------------------------------------------------
    */
    public function list(Request $request): JsonResponse
    {
        try {
            $query = User::where('role', 'member')
                ->with('savings');

            if ($search = $request->get('search')) {
                $query->where(fn($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                );
            }

            if ($status = $request->get('status')) {
                $query->where('is_active', $status === 'aktif');
            }

            $users = $query->orderBy('name')->paginate($request->get('per_page', 10));

            $items = $users->map(function ($user) {
                $balances = Savings::getBalanceByType($user->id);
                return [
                    'id'        => $user->id,
                    'name'      => $user->name,
                    'email'     => $user->email,
                    'is_active' => $user->is_active,
                    'pokok'     => $balances['pokok'],
                    'wajib'     => $balances['wajib'],
                    'sukarela'  => $balances['sukarela'],
                    'total'     => $balances['total'],
                ];
            });

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $users->total(),
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SUMMARY — Stat cards global
    |--------------------------------------------------------------------------
    */
    public function summary(): JsonResponse
    {
        try {
            $profitSummary = SavingProfitService::getSummary();

            return response()->json([
                'success' => true,
                'data'    => [
                    'total_all'      => (float) Savings::sum('balance'),
                    'total_pokok'    => (float) Savings::pokok()->sum('balance'),
                    'total_wajib'    => (float) Savings::wajib()->sum('balance'),
                    'total_sukarela' => (float) Savings::sukarela()->sum('balance'),
                    'total_accounts' => User::where('role', 'member')->where('is_active', true)->count(),
                    'profit_summary' => $profitSummary,
                ],
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TRANSACTIONS — Riwayat transaksi per anggota
    |--------------------------------------------------------------------------
    */
    public function transactions(User $simpanan, Request $request): JsonResponse
    {
        try {
            $query = SavingTransaction::where('user_id', $simpanan->id)
                ->with('savings:id,type')
                ->orderBy('created_at', 'desc');

            // Filter by saving type
            if ($type = $request->get('saving_type')) {
                $query->whereHas('savings', fn($q) => $q->where('type', $type));
            }

            // Filter by transaction type
            if ($txType = $request->get('tx_type')) {
                $query->where('type', $txType);
            }

            $transactions = $query->paginate($request->get('per_page', 15));

            $items = $transactions->map(fn($t) => [
                'id'           => $t->id,
                'saving_type'  => $t->savings?->type ?? '-',
                'type'         => $t->type,
                'amount'       => (float) $t->amount,
                'description'  => $t->description ?? '-',
                'created_at'   => $t->created_at?->format('d M Y H:i'),
            ]);

            return response()->json([
                'success'      => true,
                'data'         => $items,
                'total'        => $transactions->total(),
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
            ]);

        } catch (\Throwable $e) {
            return $this->err($e);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PROFIT HISTORY — Riwayat bagi hasil per anggota
    |--------------------------------------------------------------------------
    */
    public function profitHistory(User $simpanan): JsonResponse
    {
        try {
            $savings = Savings::where('user_id', $simpanan->id)
                ->where('type', 'sukarela')
                ->first();

            if (!$savings) {
                return response()->json(['success' => true, 'data' => []]);
            }

            $profits = SavingProfitService::getProfitHistory($savings->id);

            $items = $profits->map(fn($p) => [
                'id'               => $p->id,
                'period'           => \Carbon\Carbon::parse($p->period_start)->format('F Y'),
                'principal_amount' => (float) $p->principal_amount,
                'profit_amount'    => (float) $p->profit_amount,
                'rate_percent'     => $p->rate?->rate_percent ?? '-',
                'status'           => $p->status,
                'distributed_at'   => $p->distributed_at?->format('d M Y'),
            ]);

            return response()->json(['success' => true, 'data' => $items]);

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