<?php

namespace App\Services;

use App\Models\Savings;
use App\Models\SavingTransaction;
use App\Services\Ledger\LedgerPosting;
use Illuminate\Support\Facades\DB;

class SavingService
{
    /*
    |--------------------------------------------------------------------------
    | DEPOSIT
    |--------------------------------------------------------------------------
    */
    public static function deposit(
        int    $userId,
        float  $amount,
        string $type        = Savings::TYPE_SUKARELA,
        string $description = null,
        ?int   $createdBy   = null,
        bool   $postLedger  = true   // false = setoran non-tunai (bagi hasil/SHU) yang dijurnal sendiri oleh pemanggil
    ): array {
        if ($amount <= 0) {
            throw new \Exception('Nominal deposit harus lebih dari 0.');
        }
        self::assertWholeRupiah($amount);

        if (!in_array($type, Savings::TYPES)) {
            throw new \Exception("Jenis simpanan '{$type}' tidak valid.");
        }

        return DB::transaction(function () use ($userId, $amount, $type, $description, $createdBy, $postLedger) {

            $savings = Savings::getOrCreate($userId, $type);
            $savings->balance += $amount;
            $savings->save();

            $transaction = SavingTransaction::create([
                'savings_id'  => $savings->id,
                'user_id'     => $userId,
                'type'        => 'deposit',
                'amount'      => $amount,
                'description' => $description ?? "Setor {$type}",
                'created_by'  => $createdBy,
            ]);

            if ($postLedger) {
                LedgerPosting::savingDeposit($transaction, $type);
            }

            return [
                'transaction' => $transaction,
                'balance'     => (float) $savings->balance,
                'type'        => $type,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | WITHDRAW
    |--------------------------------------------------------------------------
    */
    public static function withdraw(
        int    $userId,
        float  $amount,
        string $type        = Savings::TYPE_SUKARELA,
        string $description = null,
        ?int   $createdBy   = null,
        bool   $postLedger  = true
    ): array {
        if ($amount <= 0) {
            throw new \Exception('Nominal penarikan harus lebih dari 0.');
        }
        self::assertWholeRupiah($amount);

        return DB::transaction(function () use ($userId, $amount, $type, $description, $createdBy, $postLedger) {

            $savings = Savings::where('user_id', $userId)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            if (!$savings) {
                throw new \Exception("Akun simpanan {$type} tidak ditemukan.");
            }

            if ($amount > $savings->balance) {
                throw new \Exception("Saldo {$type} tidak mencukupi. Saldo: Rp " . number_format($savings->balance, 0, ',', '.'));
            }

            $savings->balance -= $amount;
            $savings->save();

            $transaction = SavingTransaction::create([
                'savings_id'  => $savings->id,
                'user_id'     => $userId,
                'type'        => 'withdrawal',
                'amount'      => $amount,
                'description' => $description ?? "Tarik {$type}",
                'created_by'  => $createdBy,
            ]);

            if ($postLedger) {
                LedgerPosting::savingWithdrawal($transaction, $type);
            }

            return [
                'transaction' => $transaction,
                'balance'     => (float) $savings->balance,
                'type'        => $type,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ADJUST — Koreksi saldo manual oleh admin
    |--------------------------------------------------------------------------
    */
    public static function adjust(
        int    $userId,
        float  $amount,   // bisa negatif (pengurangan) atau positif (penambahan)
        string $type        = Savings::TYPE_SUKARELA,
        string $description = null,
        ?int   $createdBy   = null
    ): array {
        return DB::transaction(function () use ($userId, $amount, $type, $description, $createdBy) {

            $savings = Savings::getOrCreate($userId, $type);

            $newBalance = $savings->balance + $amount;

            if ($newBalance < 0) {
                throw new \Exception('Saldo tidak boleh minus setelah adjustment.');
            }

            $savings->balance = $newBalance;
            $savings->save();

            $transaction = SavingTransaction::create([
                'savings_id'  => $savings->id,
                'user_id'     => $userId,
                'type'        => 'adjustment',
                'amount'      => abs($amount),
                'description' => $description ?? ($amount >= 0 ? "Koreksi tambah {$type}" : "Koreksi kurang {$type}"),
                'created_by'  => $createdBy,
            ]);

            return [
                'transaction' => $transaction,
                'balance'     => (float) $savings->balance,
                'type'        => $type,
                'adjustment'  => $amount,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GET BALANCE
    |--------------------------------------------------------------------------
    */
    public static function getBalance(int $userId, string $type = null): float
    {
        if ($type) {
            return (float) Savings::where('user_id', $userId)
                ->where('type', $type)
                ->value('balance') ?? 0;
        }

        // Total semua type
        return (float) Savings::where('user_id', $userId)->sum('balance');
    }

    public static function getBalanceByType(int $userId): array
    {
        return Savings::getBalanceByType($userId);
    }

    /*
    |--------------------------------------------------------------------------
    | GET TRANSACTIONS
    |--------------------------------------------------------------------------
    */
    public static function getTransactions(int $userId, string $type = null)
    {
        $query = SavingTransaction::where('user_id', $userId)
            ->orderBy('created_at', 'desc');

        if ($type) {
            // Join ke savings untuk filter by type
            $query->whereHas('savings', fn($q) => $q->where('type', $type));
        }

        return $query->get();
    }

    /** Buku besar bekerja dalam rupiah bulat; nominal simpanan juga harus bulat. */
    private static function assertWholeRupiah(float $amount): void
    {
        if ($amount != floor($amount)) {
            throw new \Exception('Nominal harus bilangan bulat (rupiah, tanpa desimal).');
        }
    }
}
