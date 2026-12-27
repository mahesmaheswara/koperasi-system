<?php

/*
 * Tes tampilan 360 derajat anggota (MemberProfileService) di SQLite in-memory.
 */

use App\Models\Loan;
use App\Models\User;
use App\Services\Loan\RepaymentService;
use App\Services\LoanService;
use App\Services\Member\MemberProfileService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

function memberExtraTables(): void
{
    Schema::create('savings', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type')->default('sukarela');
        $t->decimal('balance', 15, 2)->default(0); $t->decimal('monthly_amount', 15, 2)->nullable();
        $t->string('status')->default('active'); $t->timestamps();
    });
    Schema::create('saving_transactions', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('savings_id'); $t->unsignedBigInteger('user_id');
        $t->unsignedBigInteger('created_by')->nullable(); $t->string('type');
        $t->decimal('amount', 15, 2); $t->text('description')->nullable(); $t->timestamps();
    });
    Schema::create('saving_profits', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('savings_id'); $t->unsignedBigInteger('saving_rate_id')->nullable();
        $t->decimal('principal_amount', 15, 2)->default(0); $t->decimal('profit_amount', 15, 2)->default(0);
        $t->date('period_start')->nullable(); $t->date('period_end')->nullable();
        $t->timestamp('distributed_at')->nullable(); $t->unsignedBigInteger('distributed_by')->nullable();
        $t->string('status')->default('pending'); $t->timestamps();
    });
    Schema::create('shu_periods', function (Blueprint $t) { $t->id(); $t->integer('year'); $t->timestamps(); });
    Schema::create('shu_distributions', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('shu_period_id'); $t->unsignedBigInteger('user_id');
        foreach (['shu_modal', 'shu_usaha', 'shu_total', 'pph_amount', 'shu_net'] as $c) { $t->decimal($c, 15, 2)->default(0); }
        $t->string('status')->default('pending'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
    });
}

beforeEach(function () {
    foreach (['journal_lines', 'journals', 'fiscal_years', 'accounts', 'users', 'saving_profits', 'shu_distributions', 'shu_periods', 'saving_transactions', 'savings', 'payment_allocations', 'payments', 'loan_installments', 'loans'] as $t) {
        Schema::dropIfExists($t);
    }

    // Persetujuan dan pembayaran pinjaman otomatis dijurnal, jadi tabel pembukuan ikut dibutuhkan.
    Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); });
    memberExtraTables();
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

function profile(int $userId = 1): array
{
    return app(MemberProfileService::class)->build(User::make(['name' => 'X'])->forceFill(['id' => $userId]));
}

it('menampilkan sisa utang, total dibayar, dan rincian pokok/jasa dengan benar', function () {
    DB::table('users')->insert(['id' => 5, 'name' => 'Petugas Kasir']);
    $loan = LoanService::approveLoan(LoanService::createLoan(1, 200_000, 12, 0.5)->id, 5);

    app(RepaymentService::class)->pay($loan->id, 25_000, 'tunai', 5);
    app(RepaymentService::class)->pay($loan->id, 17_000, 'tunai', 5);

    $d = profile()['debt'];

    expect($d['borrowed'])->toBe(200_000)
        ->and($d['paid_total'])->toBe(42_000)
        ->and($d['paid_principal'] + $d['paid_interest'])->toBe(42_000)
        ->and($d['remaining_total'])->toBe((int) $loan->total_payable - 42_000)
        ->and($d['remaining_total'])->toBe($d['remaining_principal'] + $d['remaining_interest'])
        ->and($d['overdue_count'])->toBe(0)
        ->and($d['next_due']['no'])->toBe(3);
});

it('mendeteksi tunggakan, hari terlambat, dan angsuran terlambat per baris jadwal', function () {
    $loan = LoanService::approveLoan(LoanService::createLoan(1, 200_000, 12, 0.5)->id, 5);

    Carbon::setTestNow('2027-04-10 09:00:00'); // jatuh tempo ke-1..2 (28 Feb, 31 Mar) sudah lewat

    $p = profile();
    $rows = $p['loans'][0]['schedule'];

    expect($p['debt']['overdue_count'])->toBe(2)
        ->and($p['debt']['overdue_amount'])->toBe(25_000 + 17_000)
        ->and($p['debt']['max_late_days'])->toBe(41)
        ->and($rows[0]['status'])->toBe('overdue')
        ->and($rows[2]['status'])->toBe('unpaid');
});

it('mencatat pelunasan dipercepat beserta alokasi dan nama petugas', function () {
    DB::table('users')->insert(['id' => 7, 'name' => 'Budi Kasir']);
    $loan = LoanService::approveLoan(LoanService::createLoan(1, 200_000, 12, 0.5)->id, 7);
    app(RepaymentService::class)->pay($loan->id, 25_000, 'tunai', 7);

    $quote = app(RepaymentService::class)->quote($loan->refresh());
    app(RepaymentService::class)->settle($loan->id, 7, (int) $quote['total']);

    $p = profile();

    expect($p['loans'][0]['status'])->toBe('completed')
        ->and($p['loans'][0]['progress'])->toBeGreaterThanOrEqual(90)
        ->and($p['debt']['remaining_total'])->toBe(0)
        ->and($p['debt']['settled_total'])->toBe((int) $quote['total'])
        ->and($p['payments'])->toHaveCount(2)
        ->and($p['payments'][0]['type'])->toBe('early_settlement')
        ->and($p['payments'][0]['by'])->toBe('Budi Kasir')
        ->and(count($p['payments'][0]['allocations']))->toBeGreaterThan(0)
        ->and(collect($p['timeline'])->pluck('kind')->all())->toContain('settle', 'pay', 'approve', 'done');
});

it('menggabungkan simpanan, bagi hasil, SHU ke ringkasan dan timeline terurut terbaru dulu', function () {
    $loan = LoanService::approveLoan(LoanService::createLoan(1, 100_000, 6, 0.5)->id, 5);

    DB::table('savings')->insert([
        ['id' => 1, 'user_id' => 1, 'type' => 'pokok', 'balance' => 100000, 'monthly_amount' => null, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 2, 'user_id' => 1, 'type' => 'sukarela', 'balance' => 450000, 'monthly_amount' => 50000, 'created_at' => now(), 'updated_at' => now()],
    ]);
    DB::table('saving_transactions')->insert([
        ['savings_id' => 2, 'user_id' => 1, 'type' => 'deposit', 'amount' => 500000, 'created_at' => '2027-01-05', 'updated_at' => '2027-01-05'],
        ['savings_id' => 2, 'user_id' => 1, 'type' => 'withdrawal', 'amount' => 50000, 'created_at' => '2027-01-20', 'updated_at' => '2027-01-20'],
    ]);
    DB::table('saving_profits')->insert(['savings_id' => 2, 'profit_amount' => 1500, 'period_start' => '2026-12-01',
        'period_end' => '2026-12-31', 'distributed_at' => '2027-01-10', 'status' => 'distributed', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('shu_periods')->insert(['id' => 1, 'year' => 2026, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('shu_distributions')->insert(['shu_period_id' => 1, 'user_id' => 1, 'shu_net' => 90000,
        'status' => 'paid', 'paid_at' => '2027-01-25', 'created_at' => now(), 'updated_at' => now()]);

    $p = profile();
    $sv = $p['savings'];

    expect($sv['total'])->toBe(550_000)
        ->and($sv['by_type']['sukarela']['deposit'])->toBe(500_000)
        ->and($sv['by_type']['sukarela']['withdraw'])->toBe(50_000)
        ->and($sv['by_type']['sukarela']['monthly'])->toBe(50_000)
        ->and($sv['profit_total'])->toBe(1_500)
        ->and($p['shuTotal'])->toBe(90_000);

    $times = array_map(fn ($e) => $e['at']->timestamp, $p['timeline']);
    $sorted = $times; rsort($sorted);
    expect($times)->toBe($sorted)
        ->and(collect($p['timeline'])->pluck('kind')->unique()->all())->toContain('saving', 'profit', 'shu', 'loan');
});

it('anggota tanpa data apa pun tetap menghasilkan struktur kosong yang aman', function () {
    $p = profile(99);

    expect($p['debt']['remaining_total'])->toBe(0)
        ->and($p['debt']['next_due'])->toBeNull()
        ->and($p['loans'])->toHaveCount(0)
        ->and($p['savings']['total'])->toBe(0)
        ->and($p['timeline'])->toBe([]);
});

it('tidak mencampur data anggota lain', function () {
    LoanService::approveLoan(LoanService::createLoan(1, 100_000, 6, 0.5)->id, 5);
    LoanService::approveLoan(LoanService::createLoan(2, 300_000, 6, 0.5)->id, 5);

    expect(profile(1)['debt']['borrowed'])->toBe(100_000)
        ->and(profile(2)['debt']['borrowed'])->toBe(300_000);
});
