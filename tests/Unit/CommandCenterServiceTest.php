<?php

/*
 * Tes Pusat Kendali dashboard (CommandCenterService) di SQLite in-memory.
 */

use App\Services\Dashboard\CommandCenterService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    foreach (['payments', 'loan_installments', 'loans', 'users'] as $t) { Schema::dropIfExists($t); }
    Schema::create('users', function (Blueprint $t) {
        $t->id(); $t->string('name')->nullable(); $t->string('role')->default('member');
        $t->string('status')->default('active'); $t->boolean('is_active')->default(true); $t->timestamps();
    });
    Schema::create('loans', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('user_id'); $t->string('status')->default('active'); $t->timestamps();
    });
    Schema::create('loan_installments', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('loan_id'); $t->unsignedSmallInteger('installment_number')->default(1);
        $t->date('due_date'); $t->unsignedBigInteger('principal_amount')->default(0); $t->unsignedBigInteger('interest_amount')->default(0);
        $t->unsignedBigInteger('paid_principal')->default(0); $t->unsignedBigInteger('paid_interest')->default(0);
        $t->string('status')->default('unpaid'); $t->timestamp('paid_at')->nullable(); $t->timestamps();
    });
    Carbon::setTestNow('2026-12-27 09:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function ccInstallment(int $loan, string $due, int $pokok, int $bunga, int $paidPokok = 0, string $status = 'unpaid', int $no = 1): void
{
    DB::table('loan_installments')->insert([
        'loan_id' => $loan, 'installment_number' => $no, 'due_date' => $due, 'principal_amount' => $pokok,
        'interest_amount' => $bunga, 'paid_principal' => $paidPokok, 'status' => $status,
    ]);
}

it('mengelompokkan tunggakan per angsuran ke bucket umur yang benar', function () {
    DB::table('users')->insert(['id' => 1, 'name' => 'Budi']);
    DB::table('loans')->insert(['id' => 1, 'user_id' => 1, 'status' => 'overdue']);
    ccInstallment(1, '2026-12-10', 100_000, 10_000, 0, 'overdue', 1);          // 17 hari
    ccInstallment(1, '2026-10-27', 200_000, 20_000, 0, 'overdue', 2);          // 61 hari
    ccInstallment(1, '2026-01-01', 300_000, 30_000, 0, 'overdue', 3);          // > 90 hari
    ccInstallment(1, '2026-12-30', 400_000, 40_000, 0, 'unpaid', 4);           // belum jatuh tempo

    $c = (new CommandCenterService)->collection();

    expect($c['buckets'][0]['amount'])->toBe(110_000)
        ->and($c['buckets'][2]['amount'])->toBe(220_000)
        ->and($c['buckets'][3]['amount'])->toBe(330_000)
        ->and($c['total'])->toBe(660_000)
        ->and($c['members'])->toBe(1)
        ->and($c['top'][0]['n'])->toBe(3)
        ->and($c['due_week'])->toHaveCount(1)
        ->and($c['due_week'][0]['in_days'])->toBe(3);
});

it('menghitung sisa angsuran sebagian dan mengabaikan yang lunas atau pinjaman selesai', function () {
    DB::table('users')->insert(['id' => 1, 'name' => 'Budi']);
    DB::table('loans')->insert([['id' => 1, 'user_id' => 1, 'status' => 'overdue'], ['id' => 2, 'user_id' => 1, 'status' => 'completed']]);
    ccInstallment(1, '2026-12-01', 100_000, 10_000, 40_000, 'partial', 1);   // sisa 70.000
    ccInstallment(1, '2026-11-01', 100_000, 10_000, 100_000, 'paid', 2);     // lunas
    ccInstallment(2, '2026-11-01', 500_000, 50_000, 0, 'unpaid', 1);         // pinjaman selesai

    $c = (new CommandCenterService)->collection();

    expect($c['total'])->toBe(70_000);
});

it('tetap mengembalikan semua bagian walau sebagian sumber data gagal', function () {
    Schema::dropIfExists('payments'); // today/daily/trend/activity butuh tabel ini, tidak dibuat di tes ini
    $cc = (new CommandCenterService)->build(2026);

    expect($cc)->toHaveKeys(['as_of', 'year', 'kpi', 'actions', 'health', 'collection', 'today', 'daily', 'trend', 'mix', 'activity'])
        ->and($cc['year'])->toBe(2026)
        ->and($cc['health'])->toHaveKeys(['items', 'ok', 'warn', 'fail', 'score'])
        ->and($cc['today'])->toBe([]);
});
