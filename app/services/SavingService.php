<?php
namespace App\Services;

use App\Models\User;
use App\Models\Savings;
use App\Models\SavingTransaction;
use Illuminate\Support\Facades\DB;

class SavingService
{
    /**
     * Deposit saldo ke user
     * @return SavingTransaction
     */
    public static function deposit(int $userId, float $amount, string $description): SavingTransaction
    {
        if ($amount <= 0) {
            throw new \Exception("Deposit amount must be greater than 0");
        }

        return DB::transaction(function () use ($userId, $amount, $description) {
            // Ambil atau buat record savings jika belum ada
            $savings = Savings::firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0, 'status' => 'active']
            );

            // Update saldo
            $savings->balance += $amount;
            $savings->save();

            // Buat transaksi deposit
            $transaction = SavingTransaction::create([
                'savings_id' => $savings->id,
                'user_id'    => $userId,
                'type'       => 'deposit',
                'amount'     => $amount,
                'description'=> $description,
            ]);

            return $transaction; // <- return transaksi supaya bisa diakses di luar
        });
    }

    /**
     * Withdraw saldo user
     * @return SavingTransaction
     */
    public static function withdraw(int $userId, float $amount, string $description): SavingTransaction
    {
        if ($amount <= 0) {
            throw new \Exception("Withdraw amount must be greater than 0");
        }

        // Ambil record savings
        $savings = Savings::where('user_id', $userId)->first();
        if (!$savings) {
            throw new \Exception("User belum memiliki saldo");
        }

        if ($amount > $savings->balance) {
            throw new \Exception("Insufficient balance");
        }

        return DB::transaction(function () use ($userId, $amount, $description, $savings) {
            // Kurangi saldo
            $savings->balance -= $amount;
            $savings->save();

            // Buat transaksi withdrawal
            $transaction = SavingTransaction::create([
                'savings_id' => $savings->id,
                'user_id'    => $userId,
                'type'       => 'withdrawal',
                'amount'     => $amount,
                'description'=> $description,
            ]);

            return $transaction; // <- return transaksi supaya bisa diakses di luar
        });
    }
}