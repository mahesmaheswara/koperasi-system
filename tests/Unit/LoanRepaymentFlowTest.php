<?php

/*
 * Tes alur pinjaman end-to-end (buat → setujui → bayar → lunasi) di SQLite in-memory.
 * Skema dibuat manual karena migration lama memakai SQL khusus MySQL (MODIFY ... ENUM).
 * Setelah migration dibuat portabel, pindahkan ke tests/Feature memakai RefreshDatabase.
 */

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Services\Loan\RepaymentService;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    foreach (['journal_lines', 'journals', 'fiscal_years', 'accounts', 'users', 'payment_allocations', 'payments', 'loan_installments', 'loans'] as $t) {
        Schema::dropIfExists($t);
    }

    // Persetujuan dan pembayaran pinjaman otomatis dijurnal, jadi tabel pembukuan ikut dibutuhkan.
    Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); });
    (require database_path('migrations/2026_12_25_000001_create_ledger_tables.php'))->up();
    \App\Services\Ledger\LedgerService::clearCache();

    Schema::create('loans', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('user_id');
        $t->unsignedBigInteger('principal')->default(0);
        $t->decimal('interest_rate', 5, 2)->default(0.5);
        $t->integer('tenor_months')->default(1);
        $t->unsignedBigInteger('total_interest')->nullable();
        $t->unsignedBigInteger('total_payable')->nullable();
        $t->unsignedInteger('rounding_adjustment')->default(0);
        $t->unsignedBigInteger('settlement_discount')->default(0);
        $t->unsignedBigInteger('remaining_principal')->default(0);
        $t->unsignedBigInteger('remaining_interest')->default(0);
        $t->string('status')->default('pending');
        $t->unsignedBigInteger('approved_by')->nullable();
        $t->timestamp('approved_at')->nullable();
        $t->timestamp('completed_at')->nullable();
        $t->timestamps();
    });

    Schema::create('loan_installments', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('loan_id');
        $t->integer('installment_number');
        $t->date('due_date');
        $t->unsignedBigInteger('principal_amount');
        $t->unsignedBigInteger('interest_amount');
        $t->unsignedBigInteger('total_amount');
        $t->unsignedBigInteger('paid_principal')->default(0);
        $t->unsignedBigInteger('paid_interest')->default(0);
        $t->unsignedBigInteger('penalty_amount')->default(0);
        $t->string('status')->default('unpaid');
        $t->timestamp('paid_at')->nullable();
        $t->timestamps();
        $t->unique(['loan_id', 'installment_number']);
    });

    Schema::create('payments', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('loan_id');
        $t->unsignedBigInteger('loan_installment_id')->nullable();
        $t->unsignedBigInteger('user_id');
        $t->string('payment_type');
        $t->string('payment_method', 50)->nullable();
        $t->unsignedBigInteger('amount');
        $t->date('payment_date');
        $t->timestamp('paid_at')->nullable();
        $t->unsignedBigInteger('processed_by')->nullable();
        $t->timestamps();
    });

    Schema::create('payment_allocations', function (Blueprint $t) {
        $t->id();
        $t->unsignedBigInteger('payment_id');
        $t->unsignedBigInteger('loan_installment_id');
        $t->unsignedBigInteger('interest_paid')->default(0);
        $t->unsignedBigInteger('principal_paid')->default(0);
        $t->timestamps();
    });

    Carbon::setTestNow('2027-01-31 09:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/** Pinjaman 200.000 × 12 bulan, 0,5%/bln → jasa 12.000 → bulan 1 = 25.000, bulan 2–12 = 17.000 */
function activeLoan(): Loan
{
    $loan = LoanService::createLoan(userId: 1, amount: 200_000, tenorMonths: 12, interestRate: 0.5);

    return LoanService::approveLoan($loan->id, 99);
}

function repayment(): RepaymentService
{
    return app(RepaymentService::class);
}

it('membuat jadwal terkunci saat persetujuan, bulat, dan konsisten dengan total pinjaman', function () {
    $loan = activeLoan();
    $inst = $loan->installments()->orderBy('installment_number')->get();

    expect($loan->status)->toBe('active')
        ->and($inst)->toHaveCount(12)
        ->and((int) $inst[0]->total_amount)->toBe(25_000)
        ->and((int) $inst[1]->total_amount)->toBe(17_000)
        ->and((int) $inst->sum('principal_amount'))->toBe(200_000)
        ->and((int) $inst->sum('interest_amount'))->toBe((int) $loan->total_interest)
        ->and((int) $inst->sum('total_amount'))->toBe((int) $loan->total_payable)
        ->and((int) $loan->remaining_principal)->toBe(200_000);

    // 31 Jan + 1 bulan = 28 Feb (bukan melompat ke Maret)
    expect($inst[0]->due_date->toDateString())->toBe('2027-02-28');
});

it('membayar satu angsuran penuh melunasi angsuran tertua dan mencatat alokasi', function () {
    $loan    = activeLoan();
    $payment = repayment()->pay($loan->id, 25_000, 'potong_gaji', 5);

    $first = $loan->installments()->orderBy('installment_number')->first();

    expect($first->status)->toBe('paid')
        ->and($payment->loan_installment_id)->toBe($first->id)
        ->and($payment->payment_method)->toBe('potong_gaji')
        ->and($payment->allocations)->toHaveCount(1)
        ->and((int) $payment->allocations[0]->interest_paid + (int) $payment->allocations[0]->principal_paid)->toBe(25_000)
        ->and($loan->refresh()->getRemainingTotal())->toBe((int) $loan->total_payable - 25_000);
});

it('alokasi jasa dulu baru pokok pada pembayaran sebagian', function () {
    $loan  = activeLoan();
    $first = $loan->installments()->orderBy('installment_number')->first();

    repayment()->pay($loan->id, 1_000);
    $first->refresh();

    $interestDue = (int) $first->interest_amount;
    expect((int) $first->paid_interest)->toBe(min(1_000, $interestDue))
        ->and($first->status)->toBe('partial');
});

it('satu pembayaran bisa mencakup beberapa angsuran', function () {
    $loan    = activeLoan();
    $payment = repayment()->pay($loan->id, 25_000 + 17_000 + 5_000);

    $inst = $loan->installments()->orderBy('installment_number')->get();

    expect($inst[0]->status)->toBe('paid')
        ->and($inst[1]->status)->toBe('paid')
        ->and($inst[2]->status)->toBe('partial')
        ->and($payment->loan_installment_id)->toBeNull()
        ->and($payment->allocations)->toHaveCount(3);
});

it('menolak pembayaran melebihi total sisa tagihan', function () {
    $loan = activeLoan();

    repayment()->pay($loan->id, (int) $loan->total_payable + 1);
})->throws(DomainException::class, 'melebihi');

it('menolak pembayaran untuk pinjaman yang belum aktif', function () {
    $loan = LoanService::createLoan(1, 200_000, 12, 0.5);

    repayment()->pay($loan->id, 10_000);
})->throws(DomainException::class, 'aktif');

it('lunas otomatis setelah seluruh angsuran dibayar tepat nominal', function () {
    $loan = activeLoan();
    $total = (int) $loan->total_payable;

    foreach ($loan->installments()->orderBy('installment_number')->get() as $inst) {
        repayment()->pay($loan->id, (int) $inst->total_amount);
    }

    $loan->refresh();
    expect($loan->status)->toBe('completed')
        ->and($loan->completed_at)->not->toBeNull()
        ->and((int) Payment::where('loan_id', $loan->id)->sum('amount'))->toBe($total)
        ->and($loan->getRemainingTotal())->toBe(0);
});

it('pelunasan dipercepat: diskon jasa mendatang, total dibulatkan, jadwal tetap konsisten', function () {
    config(['koperasi.loan.early_settlement_jasa_discount' => 50]);

    $loan = activeLoan();
    repayment()->pay($loan->id, 25_000);          // angsuran 1 lunas

    $quote  = repayment()->quote($loan->refresh());
    $result = repayment()->settle($loan->id, 5, $quote['total']);

    $loan->refresh();
    $inst = $loan->installments()->get();

    expect($quote['discount'])->toBeGreaterThan(0)
        ->and($quote['total'] % 1000)->toBe(0)
        ->and($result['payment']->payment_type)->toBe('early_settlement')
        ->and((int) $result['payment']->amount)->toBe($quote['total'])
        ->and($loan->status)->toBe('completed')
        ->and((int) $loan->settlement_discount)->toBe($quote['discount'])
        ->and($inst->every(fn ($i) => $i->status === 'paid'))->toBeTrue();

    // Invarian: total loan = jumlah angsuran = total yang benar-benar dibayar.
    expect((int) $inst->sum('interest_amount'))->toBe((int) $loan->total_interest)
        ->and((int) $inst->sum('total_amount'))->toBe((int) $loan->total_payable)
        ->and((int) Payment::where('loan_id', $loan->id)->sum('amount'))->toBe((int) $loan->total_payable);
});

it('pelunasan ditolak bila nominal berubah sejak pratinjau', function () {
    $loan  = activeLoan();
    $quote = repayment()->quote($loan);

    repayment()->settle($loan->id, 5, $quote['total'] + 1000);
})->throws(DomainException::class, 'berubah');

it('menandai overdue lalu mengembalikan status saat dibayar', function () {
    $loan = activeLoan();

    Carbon::setTestNow('2027-04-15 09:00:00');   // jatuh tempo 28 Feb & 31 Mar terlewat; 30 Apr belum
    LoanService::syncState($loan);

    $loan->refresh();
    $statuses = $loan->installments()->orderBy('installment_number')->pluck('status')->all();

    expect($loan->status)->toBe('overdue')
        ->and(array_slice($statuses, 0, 3))->toBe(['overdue', 'overdue', 'unpaid']);

    // Bayar seluruh tunggakan (25.000 + 17.000) → tidak ada lagi yang overdue
    repayment()->pay($loan->id, 42_000);
    $loan->refresh();

    expect($loan->status)->toBe('active');
});

it('perintah loan:sync-overdue berjalan', function () {
    activeLoan();
    Carbon::setTestNow('2027-06-15 09:00:00');

    $this->artisan('loan:sync-overdue')->assertExitCode(0);

    expect(Loan::first()->status)->toBe('overdue');
});
