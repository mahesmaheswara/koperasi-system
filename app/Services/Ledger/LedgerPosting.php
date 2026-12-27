<?php

namespace App\Services\Ledger;

use App\Models\Journal;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Models\SavingProfit;
use App\Models\SavingTransaction;
use App\Models\ShuDistribution;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pemetaan peristiwa operasional -> jurnal. Dipanggil di dalam transaksi DB yang sama
 * dengan peristiwanya, sehingga transaksi dan jurnalnya selalu ada bersamaan.
 * Semua posting idempoten (source_key) sehingga aman dipanggil ulang oleh backfill.
 */
final class LedgerPosting
{
    private const SAVING_ACCOUNT = [
        'pokok'    => 'simpanan_pokok',
        'wajib'    => 'simpanan_wajib',
        'sukarela' => 'simpanan_sukarela',
    ];

    /** Pencairan pinjaman: Dr Piutang, Cr Kas. */
    public static function loanDisbursed(Loan $loan): ?Journal
    {
        $amount = self::rp($loan->principal);
        if ($amount <= 0) {
            return null;
        }

        return LedgerService::post([
            'date'        => $loan->approved_at ?? now(),
            'description' => "Pencairan pinjaman #{$loan->id}" . self::who($loan->user_id),
            'source_key'  => "loan:{$loan->id}:disbursement",
            'source'      => $loan,
            'created_by'  => $loan->approved_by,
            'lines'       => [
                ['account' => 'piutang_pinjaman', 'debit' => $amount],
                ['account' => 'kas', 'credit' => $amount],
            ],
        ]);
    }

    /**
     * Angsuran / pelunasan: Dr Kas (atau Bank); Cr Piutang (pokok), Cr Pendapatan Jasa, Cr Pendapatan Lain (denda).
     * Jasa diakui saat diterima (basis kas). Diskon pelunasan tidak dijurnal: jasa itu memang tidak diterima.
     */
    public static function paymentReceived(Payment $payment): ?Journal
    {
        $amount = self::rp($payment->amount);
        if ($amount <= 0) {
            return null;
        }

        [$principal, $interest] = self::split($payment, $amount);
        $other = $amount - $principal - $interest;       // denda / selisih

        $cash = in_array($payment->payment_method, ['transfer', 'debit'], true) ? 'bank' : 'kas';
        $date = $payment->paid_at ?? $payment->payment_date ?? $payment->created_at ?? now();
        $kind = $payment->payment_type === 'early_settlement' ? 'Pelunasan' : 'Angsuran';

        return LedgerService::post([
            'date'        => $date,
            'description' => "{$kind} pinjaman #{$payment->loan_id}" . self::who($payment->user_id),
            'source_key'  => "payment:{$payment->id}",
            'source'      => $payment,
            'created_by'  => $payment->processed_by,
            'lines'       => [
                ['account' => $cash, 'debit' => $amount],
                ['account' => 'piutang_angsuran', 'credit' => $principal],
                ['account' => 'pendapatan_jasa', 'credit' => $interest],
                ['account' => 'pendapatan_lain', 'credit' => $other, 'memo' => 'denda / selisih'],
            ],
        ]);
    }

    /** Setoran simpanan tunai: Dr Kas, Cr Simpanan. */
    public static function savingDeposit(SavingTransaction $tx, string $type): ?Journal
    {
        return self::savingCash($tx, $type, deposit: true);
    }

    /** Penarikan simpanan tunai: Dr Simpanan, Cr Kas. */
    public static function savingWithdrawal(SavingTransaction $tx, string $type): ?Journal
    {
        return self::savingCash($tx, $type, deposit: false);
    }

    /** Bagi hasil simpanan sukarela (non-tunai): Dr Jasa Sukarela (beban), Cr Simpanan Sukarela. */
    public static function savingProfit(SavingProfit $profit): ?Journal
    {
        $amount = self::rp($profit->profit_amount);
        if ($amount <= 0) {
            return null;
        }

        return LedgerService::post([
            'date'        => $profit->distributed_at ?? $profit->period_end ?? now(),
            'description' => "Bagi hasil simpanan sukarela {$profit->period_start?->format('m/Y')} (rekening #{$profit->savings_id})",
            'source_key'  => "saving_profit:{$profit->id}",
            'source'      => $profit,
            'created_by'  => $profit->distributed_by,
            'lines'       => [
                ['account' => 'jasa_sukarela', 'debit' => $amount],
                ['account' => 'simpanan_sukarela', 'credit' => $amount],
            ],
        ]);
    }

    /**
     * Pembayaran SHU anggota: Dr SHU yg Harus Dibagi (bruto); Cr Simpanan Sukarela / Kas (netto); Cr Hutang PPh.
     */
    public static function shuPaid(ShuDistribution $dist, string $method): ?Journal
    {
        $gross = self::rp($dist->shu_total);
        if ($gross <= 0) {
            return null;
        }
        $pph = min(self::rp($dist->pph_amount), $gross);
        $net = $gross - $pph;

        return LedgerService::post([
            'date'        => $dist->paid_at ?? now(),
            'description' => "Pembayaran SHU anggota #{$dist->user_id}" . match ($method) { 'simpanan' => ' ke simpanan sukarela', 'transfer' => ' via transfer', default => ' tunai' },
            'source_key'  => "shu_dist:{$dist->id}",
            'source'      => $dist,
            'created_by'  => $dist->paid_by,
            'lines'       => [
                ['account' => 'shu_hrs_dibagi', 'debit' => $gross],
                ['account' => match ($method) { 'simpanan' => 'simpanan_sukarela', 'transfer' => 'bank', default => 'kas' }, 'credit' => $net],
                ['account' => 'hutang_pph_shu', 'credit' => $pph],
            ],
        ]);
    }

    // ------------------------------------------------------------------ internal

    private static function savingCash(SavingTransaction $tx, string $type, bool $deposit): ?Journal
    {
        $amount = self::rp($tx->amount);
        if ($amount <= 0 || ! isset(self::SAVING_ACCOUNT[$type])) {
            return null;
        }
        $liability = self::SAVING_ACCOUNT[$type];

        return LedgerService::post([
            'date'        => $tx->created_at ?? now(),
            'description' => ($deposit ? 'Setoran' : 'Penarikan') . " simpanan {$type}" . self::who($tx->user_id),
            'source_key'  => "saving_tx:{$tx->id}",
            'source'      => $tx,
            'created_by'  => $tx->created_by,
            'lines'       => $deposit
                ? [['account' => 'kas', 'debit' => $amount], ['account' => $liability, 'credit' => $amount]]
                : [['account' => $liability, 'debit' => $amount], ['account' => 'kas', 'credit' => $amount]],
        ]);
    }

    /** @return array{0:int,1:int} [pokok, jasa] */
    private static function split(Payment $payment, int $amount): array
    {
        $alloc = DB::table('payment_allocations')->where('payment_id', $payment->id)
            ->selectRaw('COALESCE(SUM(principal_paid),0) p, COALESCE(SUM(interest_paid),0) i')->first();

        if ($alloc && ((int) $alloc->p + (int) $alloc->i) > 0) {
            return [(int) $alloc->p, (int) $alloc->i];
        }

        // Pembayaran lama tanpa rincian alokasi: jasa dulu pada angsuran terkait.
        if ($payment->loan_installment_id && ($inst = LoanInstallment::find($payment->loan_installment_id))) {
            $interest  = min($amount, (int) $inst->interest_amount);
            $principal = min($amount - $interest, (int) $inst->principal_amount);

            return [$principal, $interest];
        }

        // Tanpa angsuran terkait: pecah proporsional terhadap total pinjaman.
        $loan = Loan::find($payment->loan_id);
        if ($loan && (int) $loan->total_payable > 0) {
            $interest = intdiv($amount * (int) $loan->total_interest, (int) $loan->total_payable);

            return [$amount - $interest, $interest];
        }

        return [$amount, 0];
    }

    private static function who(?int $userId): string
    {
        if (! $userId) {
            return '';
        }
        $name = DB::table('users')->where('id', $userId)->value('name');

        return $name ? " - {$name}" : '';
    }

    private static function rp(mixed $value): int
    {
        return (int) round((float) $value);
    }
}
