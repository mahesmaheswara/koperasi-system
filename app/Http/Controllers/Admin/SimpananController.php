<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustSavingRequest;
use App\Http\Requests\DepositSavingRequest;
use App\Http\Requests\WithdrawSavingRequest;
use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Models\User;
use App\Services\SavingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SimpananController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(): \Illuminate\View\View
    {
        return view('admin.simpanan.index');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Detail simpanan per anggota
    |--------------------------------------------------------------------------
    */
    public function show(User $simpanan): \Illuminate\View\View
    {
        // $simpanan = User model, parameter name 'simpanan' sesuai route
        $balances = Savings::getBalanceByType($simpanan->id);

        $savingsAccounts = Savings::where('user_id', $simpanan->id)
            ->with(['profits' => fn($q) => $q->orderBy('period_start', 'desc')->limit(12)])
            ->get()
            ->keyBy('type');

        return view('admin.simpanan.show', [
            'anggota'         => $simpanan,
            'balances'        => $balances,
            'savingsAccounts' => $savingsAccounts,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DEPOSIT
    |--------------------------------------------------------------------------
    */
    public function deposit(DepositSavingRequest $request, User $simpanan): JsonResponse
    {
        try {
            $data = $request->validated();

            SavingService::deposit(
                userId:      $simpanan->id,
                amount:      (float) $data['amount'],
                type:        $data['type'],
                description: $data['description'] ?? null,
                createdBy:   auth()->id(),
            );

            $balances = Savings::getBalanceByType($simpanan->id);

            return response()->json([
                'success'  => true,
                'message'  => 'Setoran berhasil dicatat.',
                'balances' => $balances,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | WITHDRAW
    |--------------------------------------------------------------------------
    */
    public function withdraw(WithdrawSavingRequest $request, User $simpanan): JsonResponse
    {
        try {
            $data = $request->validated();

            SavingService::withdraw(
                userId:      $simpanan->id,
                amount:      (float) $data['amount'],
                type:        $data['type'],
                description: $data['description'] ?? null,
                createdBy:   auth()->id(),
            );

            $balances = Savings::getBalanceByType($simpanan->id);

            return response()->json([
                'success'  => true,
                'message'  => 'Penarikan berhasil dicatat.',
                'balances' => $balances,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ADJUST
    |--------------------------------------------------------------------------
    */
    public function adjust(AdjustSavingRequest $request, User $simpanan): JsonResponse
    {
        try {
            $data      = $request->validated();
            $amount    = (float) $data['amount'];
            $direction = $data['direction'] === 'subtract' ? -$amount : $amount;

            SavingService::adjust(
                userId:      $simpanan->id,
                amount:      $direction,
                type:        $data['type'],
                description: $data['description'],
                createdBy:   auth()->id(),
            );

            $balances = Savings::getBalanceByType($simpanan->id);

            return response()->json([
                'success'  => true,
                'message'  => 'Koreksi saldo berhasil disimpan.',
                'balances' => $balances,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | EXPORT TRANSACTIONS CSV — per anggota
    |--------------------------------------------------------------------------
    */
    public function exportTransactions(User $anggota): StreamedResponse
    {
        $transactions = SavingTransaction::whereHas('savings', fn($q) =>
            $q->where('user_id', $anggota->id)
        )->with('savings')->latest()->get();

        $filename = 'transaksi_' . str()->slug($anggota->name) . '_' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['No', 'Tanggal', 'Jenis Simpanan', 'Tipe', 'Nominal', 'Saldo Setelah', 'Keterangan']);

            $no = 1;
            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $no++,
                    $tx->created_at->format('d/m/Y H:i'),
                    ucfirst($tx->savings?->type ?? '-'),
                    ucfirst($tx->type),
                    $tx->amount,
                    $tx->balance_after ?? '-',
                    $tx->description ?? '-',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV — ringkasan simpanan semua anggota
    |--------------------------------------------------------------------------
    */
    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'all');

        $query = User::where('role', 'member')
            ->where('is_active', true)
            ->with('savings');

        $users = $query->orderBy('name')->get();

        $filename = 'simpanan_' . ($type === 'all' ? 'all' : $type) . '_' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($users, $type) {
            $handle = fopen('php://output', 'w');

            // Header CSV
            fputcsv($handle, ['No', 'Nama', 'Email', 'Saldo Pokok', 'Saldo Wajib', 'Saldo Sukarela', 'Total']);

            $no = 1;
            foreach ($users as $user) {
                $balances = Savings::getBalanceByType($user->id);
                fputcsv($handle, [
                    $no++,
                    $user->name,
                    $user->email,
                    $balances['pokok'],
                    $balances['wajib'],
                    $balances['sukarela'],
                    $balances['total'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}