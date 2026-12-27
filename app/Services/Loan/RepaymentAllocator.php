<?php

namespace App\Services\Loan;

use InvalidArgumentException;

/**
 * Alokasi pembayaran — murni (tanpa database).
 * SATU aturan untuk seluruh sistem: angsuran tertua dulu; di dalam satu
 * angsuran, JASA dulu baru POKOK.
 */
final class RepaymentAllocator
{
    /**
     * @param  list<array{id:int, interest_remaining:int, principal_remaining:int}>  $installments  urut dari tertua
     * @return array{allocations: list<array{id:int, interest:int, principal:int}>, unallocated:int}
     */
    public function allocate(array $installments, int $amount): array
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
        }

        $left        = $amount;
        $allocations = [];

        foreach ($installments as $row) {
            if ($left <= 0) {
                break;
            }

            $interest  = min($left, max($row['interest_remaining'], 0));
            $left     -= $interest;
            $principal = min($left, max($row['principal_remaining'], 0));
            $left     -= $principal;

            if ($interest > 0 || $principal > 0) {
                $allocations[] = [
                    'id'        => $row['id'],
                    'interest'  => $interest,
                    'principal' => $principal,
                ];
            }
        }

        return ['allocations' => $allocations, 'unallocated' => $left];
    }
}
