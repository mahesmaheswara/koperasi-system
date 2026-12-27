<?php

use App\Services\Loan\LoanScheduleCalculator as Calc;

it('membuat angsuran baku bulat dan sisa pembulatan masuk angsuran pertama', function () {
    // Pokok 200.000, jasa 5.000, 12 bulan → total 205.000
    $r = (new Calc(1000))->build(200_000, 12, 5_000);

    expect($r['regular_installment'])->toBe(17_000)
        ->and($r['first_installment'])->toBe(18_000)
        ->and($r['rounding_adjustment'])->toBe(0)
        ->and($r['total_payable'])->toBe(205_000);

    // Pokok & jasa angsuran pertama menanggung seluruh sisa.
    expect($r['installments'][0])->toBe(['no' => 1, 'principal' => 17_576, 'interest' => 424, 'total' => 18_000]);
    expect($r['installments'][1])->toBe(['no' => 2, 'principal' => 16_584, 'interest' => 416, 'total' => 17_000]);
});

it('membulatkan angsuran pertama ke atas dan mencatat selisihnya sebagai tambahan jasa', function () {
    // total 204.700 → bulan 1 mentah 17.700 → dibulatkan 18.000 (selisih 300)
    $r = (new Calc(1000))->build(200_000, 12, 4_700);

    expect($r['first_installment'])->toBe(18_000)
        ->and($r['rounding_adjustment'])->toBe(300)
        ->and($r['total_interest'])->toBe(5_000)
        ->and($r['total_payable'])->toBe(205_000);
});

it('menghitung jasa flat per bulan dengan aritmetika integer', function () {
    expect(Calc::totalJasa(200_000, 0.5, 12))->toBe(12_000)
        ->and(Calc::totalJasa(1_250_000, 0.75, 7))->toBe(65_625)
        ->and(Calc::totalJasa(100_000, 0.0, 12))->toBe(0);
});

it('tidak membulatkan angsuran kecil menjadi nol', function () {
    $r = (new Calc(1000))->build(100_000, 60, 0);   // 1.666/bln < 1.000? tidak: 1.666 >= 1.000
    expect($r['regular_installment'])->toBeGreaterThan(0);

    $tiny = (new Calc(1000))->build(10_000, 60, 0); // 166/bln < satuan → satuan turun ke 1
    expect($tiny['unit'])->toBe(1)
        ->and($tiny['regular_installment'])->toBe(166);
});

it('tenor 1 bulan menghasilkan satu angsuran', function () {
    $r = (new Calc(1000))->build(500_000, 1, 2_500);

    expect($r['installments'])->toHaveCount(1)
        ->and($r['first_installment'])->toBe(503_000)
        ->and($r['rounding_adjustment'])->toBe(500);
});

it('menolak input tidak valid', function () {
    (new Calc(1000))->build(0, 12, 0);
})->throws(InvalidArgumentException::class);

it('invarian terjaga untuk ribuan kombinasi acak', function () {
    mt_srand(7);

    for ($i = 0; $i < 20_000; $i++) {
        $p    = $i % 4 === 0 ? mt_rand(100_000, 100_000_000) : mt_rand(100, 100_000) * 1000;
        $n    = mt_rand(1, 60);
        $j    = Calc::totalJasa($p, mt_rand(0, 300) / 100, $n);
        $unit = [1, 500, 1000][mt_rand(0, 2)];

        $r = (new Calc($unit))->build($p, $n, $j);

        expect(array_sum(array_column($r['installments'], 'principal')))->toBe($p);
        expect(array_sum(array_column($r['installments'], 'total')))->toBe($r['total_payable']);
        expect($r['rounding_adjustment'])->toBeLessThan($r['unit']);

        foreach ($r['installments'] as $row) {
            expect($row['total'] % $r['unit'])->toBe(0);
            expect($row['principal'] + $row['interest'])->toBe($row['total']);
        }
    }
});
