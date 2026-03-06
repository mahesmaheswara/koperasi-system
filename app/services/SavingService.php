<?php

namespace App\Services;

use App\Models\Savings;
use App\Models\SavingTransaction;
use Illuminate\Support\Facades\DB;
use Exception;

class SavingService
{
    /**
     * Deposit uang ke tabungan user
     */
    public static function deposit(int $userId, float $amount, string $description = null): array
    {
        if ($amount <= 0) {
            throw new Exception("Deposit amount must be greater than 0");
        }

        return DB::transaction(function () use ($userId, $amount, $description) {

            // Ambil atau buat savings
            $savings = Savings::firstOrCreate(
                ['user_id' => $userId],
                [
                    'balance' => 0,
                    'status' => 'active'
                ]
            );

            // Update balance
            $savings->balance += $amount;
            $savings->save();

            // Simpan log transaksi
            $transaction = SavingTransaction::create([
                'savings_id' => $savings->id,
                'user_id' => $userId,
                'type' => 'deposit',
                'amount' => $amount,
                'description' => $description ?? 'Deposit',
                'transaction_date' => now()
            ]);

            return [
                'transaction' => $transaction,
                'balance' => $savings->balance
            ];
        });
    }

    /**
     * Penarikan uang dari tabungan
     */
    public static function withdraw(int $userId, float $amount, string $description = null): array
    {
        if ($amount <= 0) {
            throw new Exception("Withdraw amount must be greater than 0");
        }

        return DB::transaction(function () use ($userId, $amount, $description) {

            $savings = Savings::where('user_id', $userId)->first();

            if (!$savings) {
                throw new Exception("Savings account not found");
            }

            if ($amount > $savings->balance) {
                throw new Exception("Insufficient balance");
            }

            // Kurangi saldo
            $savings->balance -= $amount;
            $savings->save();

            // Log transaksi
            $transaction = SavingTransaction::create([
                'savings_id' => $savings->id,
                'user_id' => $userId,
                'type' => 'withdrawal',
                'amount' => $amount,
                'description' => $description ?? 'Withdrawal',
                'transaction_date' => now()
            ]);

            return [
                'transaction' => $transaction,
                'balance' => $savings->balance
            ];
        });
    }

    /**
     * Cek saldo user
     */
    public static function getBalance(int $userId): float
    {
        $savings = Savings::where('user_id', $userId)->first();

        if (!$savings) {
            return 0;
        }

        return $savings->balance;
    }

    /**
     * Ambil riwayat transaksi
     */
    public static function getTransactions(int $userId)
    {
        return SavingTransaction::where('user_id', $userId)
        ->orderBy('created_at', 'desc')
        ->get();
    }
}