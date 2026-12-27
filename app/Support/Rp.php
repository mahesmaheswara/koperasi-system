<?php

namespace App\Support;

final class Rp
{
    /** 1234567 -> "Rp 1.234.567"; negatif -> "(Rp 1.234.567)". */
    public static function fmt(int|float|null $n): string
    {
        $n = (int) round((float) $n);
        $s = 'Rp ' . number_format(abs($n), 0, ',', '.');

        return $n < 0 ? "({$s})" : $s;
    }

    /** Angka saja, tanpa "Rp" (untuk kolom tabel). Nol ditampilkan sebagai tanda hubung. */
    public static function num(int|float|null $n): string
    {
        $n = (int) round((float) $n);
        if ($n === 0) {
            return '-';
        }
        $s = number_format(abs($n), 0, ',', '.');

        return $n < 0 ? "({$s})" : $s;
    }
}
