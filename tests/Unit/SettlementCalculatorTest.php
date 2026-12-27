<?php

use App\Services\Loan\SettlementCalculator;

function unsettled(): array
{
    return [
        ['id' => 1, 'no' => 1, 'due_date' => '2027-01-10', 'principal_remaining' => 17_576, 'interest_remaining' => 424],   // jatuh tempo
        ['id' => 2, 'no' => 2, 'due_date' => '2027-03-10', 'principal_remaining' => 16_584, 'interest_remaining' => 416],   // mendatang
        ['id' => 3, 'no' => 3, 'due_date' => '2027-04-10', 'principal_remaining' => 16_584, 'interest_remaining' => 416],   // mendatang
    ];
}

it('memberi diskon hanya untuk jasa angsuran yang belum jatuh tempo', function () {
    $q = (new SettlementCalculator())->quote(unsettled(), 0, '2027-02-01', 50, 1000);

    expect($q['interest_gross'])->toBe(1_256)
        ->and($q['discount'])->toBe(416)                // 50% dari (416+416)
        ->and($q['principal'])->toBe(50_744)
        ->and($q['subtotal'])->toBe(50_744 + 1_256 - 416)
        ->and($q['total'] % 1000)->toBe(0)
        ->and($q['total'])->toBe(52_000)
        ->and($q['rounding'])->toBe(52_000 - $q['subtotal']);
});

it('memotong diskon dari angsuran terjauh lebih dulu', function () {
    $q = (new SettlementCalculator())->quote(unsettled(), 0, '2027-02-01', 50, 1000);

    expect($q['waivers'])->toBe([3 => 408 + 8])       // 416 seluruhnya dari angsuran 3
        ->and(array_sum($q['waivers']))->toBe($q['discount']);
});

it('tanpa diskon bila persen 0 atau semua angsuran sudah jatuh tempo', function () {
    $calc = new SettlementCalculator();

    expect($calc->quote(unsettled(), 0, '2027-02-01', 0, 1000)['discount'])->toBe(0)
        ->and($calc->quote(unsettled(), 0, '2027-12-01', 50, 1000)['discount'])->toBe(0);
});

it('menyertakan denda dan membebankan pembulatan ke angsuran tertua', function () {
    $q = (new SettlementCalculator())->quote(unsettled(), 50_000, '2027-02-01', 50, 1000);

    expect($q['penalty'])->toBe(50_000)
        ->and($q['total'] % 1000)->toBe(0)
        ->and($q['rounding_installment_id'])->toBe(1);
});
