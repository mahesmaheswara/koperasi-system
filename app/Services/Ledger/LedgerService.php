<?php

namespace App\Services\Ledger;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Journal;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu penulisan buku besar.
 *  - double-entry: total debit = total kredit, semua nominal rupiah bulat
 *  - jurnal tetap: tidak ada update/delete; koreksi lewat jurnal pembalik
 *  - tahun buku yang sudah ditutup tidak menerima jurnal baru
 *  - posting otomatis idempoten lewat source_key
 */
final class LedgerService
{
    /** @var array<string, Account> */
    private static array $cache = [];

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    /** Cari akun berdasarkan key (mis. 'kas') atau kode (mis. '1000.01'). */
    public static function account(string $keyOrCode): Account
    {
        if (isset(self::$cache[$keyOrCode])) {
            return self::$cache[$keyOrCode];
        }

        $account = Account::where('key', $keyOrCode)->first() ?? Account::where('code', $keyOrCode)->first();
        if (! $account) {
            throw new LedgerException("Akun '{$keyOrCode}' tidak ditemukan.");
        }

        return self::$cache[$keyOrCode] = $account;
    }

    /**
     * @param array{
     *   date: \DateTimeInterface|string,
     *   description: string,
     *   lines: list<array{account:string, debit?:int|float|string, credit?:int|float|string, memo?:?string}>,
     *   type?: string, source_key?: ?string, source?: ?\Illuminate\Database\Eloquent\Model,
     *   created_by?: ?int, allow_closed?: bool
     * } $spec
     */
    public static function post(array $spec): Journal
    {
        $date = Carbon::parse($spec['date'])->startOfDay();
        $type = $spec['type'] ?? 'AUTO';
        $key  = $spec['source_key'] ?? null;

        if ($key && ($existing = Journal::where('source_key', $key)->first())) {
            return $existing->load('lines.account');
        }

        $lines = [];
        foreach (array_values($spec['lines']) as $i => $l) {
            $n      = $i + 1;
            $debit  = self::amount($l['debit'] ?? 0, "baris {$n}");
            $credit = self::amount($l['credit'] ?? 0, "baris {$n}");

            if ($debit === 0 && $credit === 0) {
                continue;
            }
            if ($debit > 0 && $credit > 0) {
                throw new LedgerException("Baris {$n} tidak boleh mengisi debit dan kredit sekaligus.");
            }

            $lines[] = [
                'account' => self::account($l['account']),
                'debit'   => $debit,
                'credit'  => $credit,
                'memo'    => $l['memo'] ?? null,
            ];
        }

        if (count($lines) < 2) {
            throw new LedgerException('Jurnal minimal memiliki dua baris bernilai.');
        }

        $sumDebit  = array_sum(array_column($lines, 'debit'));
        $sumCredit = array_sum(array_column($lines, 'credit'));
        if ($sumDebit !== $sumCredit) {
            throw new LedgerException(sprintf(
                'Jurnal tidak seimbang: debit Rp %s, kredit Rp %s.',
                number_format($sumDebit, 0, ',', '.'),
                number_format($sumCredit, 0, ',', '.')
            ));
        }

        if (! ($spec['allow_closed'] ?? false) && FiscalYear::isYearClosed($date->year)) {
            throw new LedgerException("Tahun buku {$date->year} sudah ditutup; jurnal tanggal {$date->format('d-m-Y')} ditolak.");
        }

        try {
            return DB::transaction(function () use ($spec, $date, $type, $key, $lines) {
                $source = $spec['source'] ?? null;

                $journal = Journal::create([
                    'date'        => $date->toDateString(),
                    'type'        => $type,
                    'description' => mb_substr($spec['description'], 0, 255),
                    'source_key'  => $key,
                    'source_type' => $source ? get_class($source) : null,
                    'source_id'   => $source?->getKey(),
                    'reversal_of' => $spec['reversal_of'] ?? null,
                    'created_by'  => $spec['created_by'] ?? null,
                ]);

                $now  = now();
                $rows = array_map(fn ($l) => [
                    'journal_id' => $journal->id,
                    'account_id' => $l['account']->id,
                    'debit'      => $l['debit'],
                    'credit'     => $l['credit'],
                    'memo'       => $l['memo'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $lines);
                DB::table('journal_lines')->insert($rows);

                $journal->number = sprintf('%s-%s-%06d', $type, $date->format('Y'), $journal->id);
                $journal->save();

                return $journal->load('lines.account');
            });
        } catch (UniqueConstraintViolationException $e) {
            // Posting ganda bersamaan untuk source_key yang sama: kembalikan yang sudah ada.
            if ($key && ($existing = Journal::where('source_key', $key)->first())) {
                return $existing->load('lines.account');
            }
            throw $e;
        }
    }

    /** Jurnal pembalik: sisi debit/kredit ditukar. Jurnal asal tidak diubah. */
    public static function reverse(Journal $journal, ?string $reason = null, ?int $by = null, $date = null, bool $allowClosed = false): Journal
    {
        if ($journal->reversal_of) {
            throw new LedgerException('Jurnal pembalik tidak dapat dibalik lagi.');
        }
        if ($journal->isReversed()) {
            throw new LedgerException("Jurnal {$journal->number} sudah dibalik.");
        }

        $journal->loadMissing('lines.account');

        return self::post([
            'date'         => $date ?? now(),
            'type'         => $journal->type === 'CLOSING' ? 'CLOSING' : 'JU',
            'description'  => trim("Pembalik {$journal->number}" . ($reason ? ": {$reason}" : '')),
            'source_key'   => "reversal:{$journal->id}",
            'reversal_of'  => $journal->id,
            'created_by'   => $by,
            'allow_closed' => $allowClosed,
            'lines'        => $journal->lines->map(fn ($l) => [
                'account' => $l->account->code,
                'debit'   => $l->credit,
                'credit'  => $l->debit,
                'memo'    => $l->memo,
            ])->all(),
        ]);
    }

    private static function amount(mixed $value, string $where): int
    {
        if ($value === '' || $value === null) {
            return 0;
        }
        if (! is_numeric($value)) {
            throw new LedgerException("Nominal {$where} bukan angka.");
        }
        $f = (float) $value;
        if ($f < 0) {
            throw new LedgerException("Nominal {$where} tidak boleh negatif.");
        }
        if ($f != floor($f)) {
            throw new LedgerException("Nominal {$where} harus bilangan bulat (rupiah, tanpa desimal).");
        }

        return (int) $f;
    }
}
