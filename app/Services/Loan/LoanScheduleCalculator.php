<?php

namespace App\Services\Loan;

use InvalidArgumentException;
use LogicException;

/**
 * Kalkulator jadwal angsuran — murni (tanpa database), seluruhnya integer Rupiah.
 *
 * Aturan:
 *  1. Total bayar  = pokok + jasa.
 *  2. Angsuran baku (bulan 2..n) = total / tenor, dibulatkan KE BAWAH ke kelipatan satuan.
 *  3. Angsuran bulan 1 menanggung seluruh sisa (pokok + jasa), lalu dibulatkan KE ATAS
 *     ke kelipatan satuan. Selisih pembulatan ke atas = tambahan jasa (rounding_adjustment).
 *  4. Jasa per bulan baku = total jasa / tenor (ke bawah); sisanya ke bulan 1.
 *     Pokok baku = angsuran baku - jasa baku; sisanya ke bulan 1.
 */
final class LoanScheduleCalculator
{
    public function __construct(private readonly int $unit = 1000)
    {
        if ($unit < 1) {
            throw new InvalidArgumentException('Satuan pembulatan minimal 1.');
        }
    }

    public static function fromConfig(): self
    {
        return new self((int) config('koperasi.loan.rounding_unit', 1000));
    }

    /**
     * Total jasa flat per bulan. $monthlyRatePercent mis. 0.5 untuk 0,5%/bulan.
     * Aritmetika integer (basis poin), pembulatan half-up ke Rupiah.
     */
    public static function totalJasa(int $principal, float $monthlyRatePercent, int $tenor): int
    {
        $basisPoints = (int) round($monthlyRatePercent * 100);

        return intdiv($principal * $tenor * $basisPoints + 5000, 10000);
    }

    /**
     * @return array{
     *   principal:int, total_interest:int, total_payable:int, rounding_adjustment:int,
     *   unit:int, first_installment:int, regular_installment:int,
     *   installments: list<array{no:int, principal:int, interest:int, total:int}>
     * }
     */
    public function build(int $principal, int $tenor, int $totalJasa): array
    {
        if ($principal <= 0) {
            throw new InvalidArgumentException('Pokok pinjaman harus lebih dari 0.');
        }
        if ($tenor < 1) {
            throw new InvalidArgumentException('Tenor minimal 1 bulan.');
        }
        if ($totalJasa < 0) {
            throw new InvalidArgumentException('Total jasa tidak boleh negatif.');
        }

        $total    = $principal + $totalJasa;
        $perMonth = intdiv($total, $tenor);

        // Pinjaman sangat kecil: angsuran < satuan → jangan dibulatkan ke 0.
        $unit = $perMonth >= $this->unit ? $this->unit : 1;

        $regular       = intdiv($perMonth, $unit) * $unit;
        $jasaRegular   = min(intdiv($totalJasa, $tenor), $regular);
        $pokokRegular  = $regular - $jasaRegular;

        $firstRaw   = $total - $regular * ($tenor - 1);
        $first      = self::ceilTo($firstRaw, $unit);
        $rounding   = $first - $firstRaw;
        $firstPokok = $principal - $pokokRegular * ($tenor - 1);
        $firstJasa  = $first - $firstPokok;

        if ($firstPokok < 0 || $firstJasa < 0) {
            throw new LogicException('Komposisi pokok/jasa angsuran pertama tidak valid.');
        }

        $rows = [[
            'no'        => 1,
            'principal' => $firstPokok,
            'interest'  => $firstJasa,
            'total'     => $first,
        ]];

        for ($no = 2; $no <= $tenor; $no++) {
            $rows[] = [
                'no'        => $no,
                'principal' => $pokokRegular,
                'interest'  => $jasaRegular,
                'total'     => $regular,
            ];
        }

        $result = [
            'principal'           => $principal,
            'total_interest'      => $totalJasa + $rounding,
            'total_payable'       => $total + $rounding,
            'rounding_adjustment' => $rounding,
            'unit'                => $unit,
            'first_installment'   => $first,
            'regular_installment' => $regular,
            'installments'        => $rows,
        ];

        $this->assertInvariants($result);

        return $result;
    }

    public static function ceilTo(int $value, int $unit): int
    {
        return intdiv($value + $unit - 1, $unit) * $unit;
    }

    private function assertInvariants(array $r): void
    {
        $sumPokok = array_sum(array_column($r['installments'], 'principal'));
        $sumJasa  = array_sum(array_column($r['installments'], 'interest'));
        $sumTotal = array_sum(array_column($r['installments'], 'total'));

        if ($sumPokok !== $r['principal']
            || $sumJasa !== $r['total_interest']
            || $sumTotal !== $r['total_payable']) {
            throw new LogicException('Jadwal angsuran tidak konsisten dengan total pinjaman.');
        }
    }
}
