<?php

use App\Services\Loan\RepaymentAllocator;

function rows(): array
{
    return [
        ['id' => 1, 'interest_remaining' => 424, 'principal_remaining' => 17_576],
        ['id' => 2, 'interest_remaining' => 416, 'principal_remaining' => 16_584],
        ['id' => 3, 'interest_remaining' => 416, 'principal_remaining' => 16_584],
    ];
}

it('mengalokasikan jasa dulu lalu pokok pada angsuran tertua', function () {
    $r = (new RepaymentAllocator())->allocate(rows(), 1_000);

    expect($r['allocations'])->toBe([['id' => 1, 'interest' => 424, 'principal' => 576]])
        ->and($r['unallocated'])->toBe(0);
});

it('mengalir ke angsuran berikutnya setelah angsuran tertua lunas', function () {
    $r = (new RepaymentAllocator())->allocate(rows(), 18_000 + 17_000 + 500);

    expect($r['allocations'])->toHaveCount(3)
        ->and($r['allocations'][0])->toBe(['id' => 1, 'interest' => 424, 'principal' => 17_576])
        ->and($r['allocations'][1])->toBe(['id' => 2, 'interest' => 416, 'principal' => 16_584])
        ->and($r['allocations'][2])->toBe(['id' => 3, 'interest' => 416, 'principal' => 84])
        ->and($r['unallocated'])->toBe(0);
});

it('mengembalikan sisa yang tidak teralokasi bila nominal melebihi tagihan', function () {
    $r = (new RepaymentAllocator())->allocate(rows(), 100_000);

    expect($r['unallocated'])->toBe(100_000 - (18_000 + 17_000 + 17_000));
});

it('menolak nominal nol atau negatif', function () {
    (new RepaymentAllocator())->allocate(rows(), 0);
})->throws(InvalidArgumentException::class);
