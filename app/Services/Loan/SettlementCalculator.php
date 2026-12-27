<?php

namespace App\Services\Loan;

/**
 * Kalkulator pelunasan dipercepat — murni (tanpa database).
 *
 *  - Diskon jasa hanya untuk jasa pada angsuran yang BELUM jatuh tempo.
 *  - Diskon dipotongkan dari angsuran terjauh lebih dulu.
 *  - Total akhir dibulatkan KE ATAS ke kelipatan satuan; selisihnya (rounding)
 *    dibebankan sebagai tambahan jasa pada angsuran tertua yang dilunasi.
 */
final class SettlementCalculator
{
    /**
     * @param  list<array{id:int, no:int, due_date:string, principal_remaining:int, interest_remaining:int}>  $installments  belum lunas, urut dari tertua
     * @return array{
     *   principal:int, interest_gross:int, discount:int, interest_net:int, penalty:int,
     *   subtotal:int, rounding:int, total:int, rounding_installment_id:?int,
     *   waivers: array<int,int>, installments: list<array{id:int,no:int,due_date:string,principal:int,interest:int,future:bool}>
     * }
     */
    public function quote(
        array $installments,
        int $penaltyTotal,
        string $today,
        int $discountPercent,
        int $unit
    ): array {
        $principal = 0;
        $interest  = 0;
        $futureInterest = 0;
        $rows = [];

        foreach ($installments as $row) {
            $future = $row['due_date'] > $today;
            $principal += $row['principal_remaining'];
            $interest  += $row['interest_remaining'];
            if ($future) {
                $futureInterest += $row['interest_remaining'];
            }
            $rows[] = [
                'id'        => $row['id'],
                'no'        => $row['no'],
                'due_date'  => $row['due_date'],
                'principal' => $row['principal_remaining'],
                'interest'  => $row['interest_remaining'],
                'future'    => $future,
            ];
        }

        $discountPercent = max(0, min(100, $discountPercent));
        $discount        = intdiv($futureInterest * $discountPercent, 100);

        // Potong diskon dari angsuran terjauh.
        $waivers = [];
        $left    = $discount;
        foreach (array_reverse($rows) as $r) {
            if ($left <= 0) {
                break;
            }
            if (! $r['future'] || $r['interest'] <= 0) {
                continue;
            }
            $w = min($left, $r['interest']);
            $waivers[$r['id']] = $w;
            $left -= $w;
        }

        $subtotal = $principal + ($interest - $discount) + $penaltyTotal;
        $total    = $subtotal > 0 ? LoanScheduleCalculator::ceilTo($subtotal, max($unit, 1)) : 0;
        $rounding = $total - $subtotal;

        return [
            'principal'               => $principal,
            'interest_gross'          => $interest,
            'discount'                => $discount,
            'interest_net'            => $interest - $discount,
            'penalty'                 => $penaltyTotal,
            'subtotal'                => $subtotal,
            'rounding'                => $rounding,
            'total'                   => $total,
            'rounding_installment_id' => $rows[0]['id'] ?? null,
            'waivers'                 => $waivers,
            'installments'            => $rows,
        ];
    }
}
