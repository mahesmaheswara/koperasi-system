<?php

/*
 * Tes pembukuan end-to-end di SQLite in-memory (skema dibuat manual, lihat LoanRepaymentFlowTest).
 */

use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\Loan;
use App\Services\Ledger\ChartOfAccounts;
use App\Services\Ledger\LedgerBackfill;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\ReportService;
use App\Services\Ledger\YearEndService;
use App\Services\Loan\RepaymentService;
use App\Services\LoanService;
use App\Services\SavingService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    foreach (['journal_lines', 'journals', 'fiscal_years', 'accounts', 'payment_allocations', 'payments', 'loan_installments',
              'loans', 'saving_transactions', 'saving_profits', 'savings', 'shu_distributions', 'shu_periods', 'users'] as $t) {
        Schema::dropIfExists($t);
    }

    Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); });
    Schema::create('loans', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('principal')->default(0);
        $t->decimal('interest_rate', 5, 2)->default(0.5); $t->integer('tenor_months')->default(1);
        $t->unsignedBigInteger('total_interest')->nullable(); $t->unsignedBigInteger('total_payable')->nullable();
        $t->unsignedInteger('rounding_adjustment')->default(0); $t->unsignedBigInteger('settlement_discount')->default(0);
        $t->unsignedBigInteger('remaining_principal')->default(0); $t->unsignedBigInteger('remaining_interest')->default(0);
        $t->string('status')->default('pending'); $t->unsignedBigInteger('approved_by')->nullable();
        $t->timestamp('approved_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps();
    });
    Schema::create('loan_installments', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('loan_id'); $t->integer('installment_number'); $t->date('due_date');
        $t->unsignedBigInteger('principal_amount'); $t->unsignedBigInteger('interest_amount'); $t->unsignedBigInteger('total_amount');
        $t->unsignedBigInteger('paid_principal')->default(0); $t->unsignedBigInteger('paid_interest')->default(0);
        $t->unsignedBigInteger('penalty_amount')->default(0); $t->string('status')->default('unpaid');
        $t->timestamp('paid_at')->nullable(); $t->timestamps();
    });
    Schema::create('payments', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('loan_id'); $t->unsignedBigInteger('loan_installment_id')->nullable();
        $t->unsignedBigInteger('user_id'); $t->string('payment_type'); $t->string('payment_method', 50)->nullable();
        $t->unsignedBigInteger('amount'); $t->date('payment_date'); $t->timestamp('paid_at')->nullable();
        $t->unsignedBigInteger('processed_by')->nullable(); $t->timestamps();
    });
    Schema::create('payment_allocations', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('payment_id'); $t->unsignedBigInteger('loan_installment_id');
        $t->unsignedBigInteger('interest_paid')->default(0); $t->unsignedBigInteger('principal_paid')->default(0); $t->timestamps();
    });
    Schema::create('savings', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type'); $t->decimal('balance', 15, 2)->default(0);
        $t->decimal('monthly_amount', 15, 2)->default(0); $t->string('status')->default('active'); $t->timestamps();
    });
    Schema::create('saving_transactions', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('savings_id'); $t->unsignedBigInteger('user_id'); $t->string('type');
        $t->decimal('amount', 15, 2); $t->string('description')->nullable(); $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
    });
    Schema::create('saving_profits', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('savings_id'); $t->unsignedBigInteger('saving_rate_id')->nullable();
        $t->decimal('principal_amount', 15, 2)->default(0); $t->decimal('profit_amount', 15, 2)->default(0);
        $t->date('period_start'); $t->date('period_end'); $t->timestamp('distributed_at')->nullable();
        $t->unsignedBigInteger('distributed_by')->nullable(); $t->string('status')->default('distributed'); $t->timestamps();
    });
    Schema::create('shu_periods', function (Blueprint $t) {
        $t->id(); $t->smallInteger('year'); $t->string('status')->default('draft'); $t->timestamps();
    });
    Schema::create('shu_distributions', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('shu_period_id'); $t->unsignedBigInteger('user_id');
        $t->decimal('shu_total', 15, 2)->default(0); $t->decimal('pph_amount', 15, 2)->default(0); $t->string('status')->default('pending');
        $t->string('paid_method')->nullable(); $t->timestamp('paid_at')->nullable(); $t->unsignedBigInteger('paid_by')->nullable(); $t->timestamps();
    });

    (require database_path('migrations/2026_12_25_000001_create_ledger_tables.php'))->up();
    LedgerService::clearCache();

    DB::table('users')->insert(['id' => 1, 'name' => 'Budi']);
    Carbon::setTestNow('2027-03-10 09:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/** Saldo bertanda satu akun (sesuai sisi normalnya) per saat ini. */
function bal(string $key): int
{
    $a = LedgerService::account($key);
    $t = ReportService::totals()->get($a->id, ['debit' => 0, 'credit' => 0]);

    return $a->signed($t['debit'], $t['credit']);
}

function opening(int $amount = 1_000_000): void
{
    LedgerService::post(['date' => '2027-01-01', 'type' => 'OPEN', 'description' => 'Saldo awal',
        'lines' => [['account' => 'kas', 'debit' => $amount], ['account' => 'modal_disetor', 'credit' => $amount]]]);
}

// ---------------------------------------------------------------- validasi jurnal

it('menolak jurnal tidak seimbang, dua sisi sekaligus, desimal, dan baris kurang', function () {
    $try = fn (array $lines) => LedgerService::post(['date' => '2027-03-10', 'description' => 'x', 'lines' => $lines]);

    expect(fn () => $try([['account' => 'kas', 'debit' => 100], ['account' => 'modal_disetor', 'credit' => 90]]))
        ->toThrow(LedgerException::class, 'tidak seimbang');
    expect(fn () => $try([['account' => 'kas', 'debit' => 100, 'credit' => 100], ['account' => 'modal_disetor', 'credit' => 0]]))
        ->toThrow(LedgerException::class);
    expect(fn () => $try([['account' => 'kas', 'debit' => 100.5], ['account' => 'modal_disetor', 'credit' => 100.5]]))
        ->toThrow(LedgerException::class, 'bulat');
    expect(fn () => $try([['account' => 'kas', 'debit' => 100]]))->toThrow(LedgerException::class, 'dua baris');
    expect(fn () => $try([['account' => 'kas', 'debit' => -5], ['account' => 'modal_disetor', 'credit' => 5]]))->toThrow(LedgerException::class);
    expect(fn () => $try([['account' => 'tidak-ada', 'debit' => 5], ['account' => 'kas', 'credit' => 5]]))->toThrow(LedgerException::class, 'tidak ditemukan');
    expect(Journal::count())->toBe(0);
});

it('posting idempoten per source_key dan menomori jurnal', function () {
    $spec = ['date' => '2027-03-10', 'description' => 'a', 'source_key' => 'k:1',
        'lines' => [['account' => 'kas', 'debit' => 500], ['account' => 'modal_disetor', 'credit' => 500]]];

    $a = LedgerService::post($spec);
    $b = LedgerService::post($spec);

    expect($b->id)->toBe($a->id)->and(Journal::count())->toBe(1)
        ->and($a->number)->toBe(sprintf('AUTO-2027-%06d', $a->id));
});

it('jurnal pembalik menukar sisi, tidak bisa dibalik dua kali, dan tidak mengubah jurnal asal', function () {
    opening(1_000);
    $j = Journal::first();
    $r = LedgerService::reverse($j, 'salah input');

    expect(bal('kas'))->toBe(0)->and(bal('modal_disetor'))->toBe(0)
        ->and($j->fresh()->isReversed())->toBeTrue()
        ->and($r->reversal_of)->toBe($j->id);

    expect(fn () => LedgerService::reverse($j))->toThrow(LedgerException::class, 'sudah dibalik');
    expect(fn () => LedgerService::reverse($r))->toThrow(LedgerException::class);
});

// ---------------------------------------------------------------- posting otomatis

it('pencairan, angsuran, dan pelunasan terjurnal; piutang cocok dengan jadwal; neraca seimbang', function () {
    config(['koperasi.loan.early_settlement_jasa_discount' => 50]);
    opening();

    $loan = LoanService::approveLoan(LoanService::createLoan(1, 200_000, 12, 0.5)->id, 9);

    expect(bal('piutang_pinjaman'))->toBe(200_000)->and(bal('kas'))->toBe(800_000);

    app(RepaymentService::class)->pay($loan->id, 25_000);        // bulan 1: pokok 24.000 + jasa 1.000
    expect(bal('kas'))->toBe(825_000)
        ->and(bal('piutang_angsuran'))->toBe(24_000)
        ->and(bal('pendapatan_jasa'))->toBe(1_000);

    $n = ReportService::neraca();
    expect($n['balanced'])->toBeTrue()
        ->and($n['total_aktiva'])->toBe(1_001_000)
        ->and($n['shu_berjalan'])->toBe(1_000);

    $quote = app(RepaymentService::class)->quote($loan->refresh());
    app(RepaymentService::class)->settle($loan->id, 9, $quote['total']);

    // Seluruh sisa pokok terbayar; jasa diterima = jasa angsuran 1 + jasa pelunasan (setelah diskon & pembulatan)
    expect(bal('piutang_pinjaman') - bal('piutang_angsuran'))->toBe(0)
        ->and(bal('pendapatan_jasa'))->toBe(1_000 + $quote['interest_net'] + $quote['rounding'])
        ->and(bal('pendapatan_lain'))->toBe($quote['penalty']);

    expect(ReportService::rekonsiliasi()['rows'][0]['ok'])->toBeTrue();
    expect(ReportService::neraca()['balanced'])->toBeTrue();
    expect(Journal::whereNull('source_key')->count())->toBe(1);   // hanya saldo awal manual
});

it('setoran dan penarikan simpanan terjurnal; non-tunai tidak menyentuh kas; nominal desimal ditolak', function () {
    SavingService::deposit(1, 150_000, 'wajib', 'iuran', 9);
    SavingService::deposit(1, 60_000, 'sukarela', null, 9);
    SavingService::withdraw(1, 10_000, 'sukarela', null, 9);

    expect(bal('simpanan_wajib'))->toBe(150_000)
        ->and(bal('simpanan_sukarela'))->toBe(50_000)
        ->and(bal('kas'))->toBe(200_000);

    SavingService::deposit(1, 5_000, 'sukarela', 'Bagi Hasil Maret', 9, postLedger: false);
    expect(bal('kas'))->toBe(200_000)->and(bal('simpanan_sukarela'))->toBe(50_000);   // jurnalnya urusan pemanggil

    expect(fn () => SavingService::deposit(1, 1000.5, 'sukarela'))->toThrow(Exception::class, 'bulat');
    expect(ReportService::neraca()['balanced'])->toBeTrue();
});

// ---------------------------------------------------------------- tutup buku

it('tutup buku membagi laba 40/25/25/10, menolak jurnal di tahun tertutup, dan bisa dibuka kembali', function () {
    opening(100_000);
    // pendapatan 10.000 (jasa 1.000 + lain 9.000), beban ATK 4.000 -> laba 6.000
    LedgerService::post(['date' => '2027-03-10', 'type' => 'BKM', 'description' => 'jasa',
        'lines' => [['account' => 'kas', 'debit' => 10_000], ['account' => 'pendapatan_jasa', 'credit' => 1_000], ['account' => 'pendapatan_lain', 'credit' => 9_000]]]);
    LedgerService::post(['date' => '2027-03-11', 'type' => 'BKK', 'description' => 'atk',
        'lines' => [['account' => 'beban_atk', 'debit' => 4_000], ['account' => 'kas', 'credit' => 4_000]]]);

    $phu = ReportService::labaRugi(2027);
    expect($phu['laba_bersih'])->toBe(6_000)->and($phu['laba_bersih_buku'])->toBe(6_000)->and($phu['akun_lain'])->toBe(0)
        ->and($phu['pembagian']['anggota']['amount'])->toBe(2_400)
        ->and($phu['pembagian']['induk']['amount'])->toBe(1_500)
        ->and($phu['pembagian']['cadangan']['amount'])->toBe(1_500)
        ->and($phu['pembagian']['pengurus']['amount'])->toBe(600);

    // belum boleh ditutup selama tahun 2027 masih berjalan
    expect(fn () => YearEndService::close(2027, 9))->toThrow(LedgerException::class, 'belum berakhir');

    Carbon::setTestNow('2028-01-15 09:00:00');
    $closing = YearEndService::close(2027, 9);

    expect($closing->type)->toBe('CLOSING')
        ->and(FiscalYear::isYearClosed(2027))->toBeTrue()
        ->and(bal('shu_hrs_dibagi'))->toBe(2_400)->and(bal('hutang_shu_induk'))->toBe(1_500)
        ->and(bal('cad_umum'))->toBe(1_500)->and(bal('dana_pengurus'))->toBe(600)
        ->and(bal('pendapatan_jasa'))->toBe(0)->and(bal('beban_atk'))->toBe(0);

    // PHU tahun itu tetap terbaca setelah ditutup (jurnal penutup dikecualikan)
    expect(ReportService::labaRugi(2027)['laba_bersih'])->toBe(6_000);
    expect(ReportService::neraca('2027-12-31')['balanced'])->toBeTrue()
        ->and(ReportService::neraca('2027-12-31')['shu_berjalan'])->toBe(0);

    expect(fn () => LedgerService::post(['date' => '2027-05-01', 'description' => 'telat',
        'lines' => [['account' => 'kas', 'debit' => 1], ['account' => 'modal_disetor', 'credit' => 1]]]))
        ->toThrow(LedgerException::class, 'sudah ditutup');
    expect(fn () => YearEndService::close(2027))->toThrow(LedgerException::class, 'sudah ditutup');

    // buka kembali -> kembali seperti sebelum ditutup, lalu bisa ditutup lagi (jurnal penutup baru)
    YearEndService::reopen(2027, 9);
    expect(FiscalYear::isYearClosed(2027))->toBeFalse()
        ->and(bal('shu_hrs_dibagi'))->toBe(0)
        ->and(ReportService::neraca('2027-12-31')['shu_berjalan'])->toBe(6_000)
        ->and(ReportService::neraca('2027-12-31')['balanced'])->toBeTrue()
        ->and(ReportService::labaRugi(2027)['laba_bersih'])->toBe(6_000);

    $again = YearEndService::close(2027, 9);
    expect($again->id)->not->toBe($closing->id)->and(bal('shu_hrs_dibagi'))->toBe(2_400);
});

it('rugi ditahan di akun PHU dan neraca tetap seimbang', function () {
    opening(10_000);
    LedgerService::post(['date' => '2027-03-11', 'description' => 'atk',
        'lines' => [['account' => 'beban_atk', 'debit' => 3_000], ['account' => 'kas', 'credit' => 3_000]]]);

    Carbon::setTestNow('2028-01-15 09:00:00');
    YearEndService::close(2027);

    expect(bal('shu_hrs_dibagi'))->toBe(0)
        ->and(LedgerService::account('phu')->signed(...array_values(ReportService::totals()->get(LedgerService::account('phu')->id))))->toBe(-3_000)
        ->and(ReportService::neraca('2027-12-31')['balanced'])->toBeTrue();
});

// ---------------------------------------------------------------- backfill & rekonsiliasi

it('backfill membukukan data lama, idempoten, dan rekonsiliasi cocok', function () {
    $now = now();
    $loanId = DB::table('loans')->insertGetId(['user_id' => 1, 'principal' => 300_000, 'interest_rate' => 0.5, 'tenor_months' => 3,
        'total_interest' => 3_000, 'total_payable' => 303_000, 'remaining_principal' => 200_000, 'remaining_interest' => 2_000,
        'status' => 'active', 'approved_at' => '2027-01-05 10:00:00', 'created_at' => $now, 'updated_at' => $now]);
    foreach ([1 => ['paid', 100_000, 1_000], 2 => ['unpaid', 0, 0], 3 => ['unpaid', 0, 0]] as $no => [$st, $pp, $pi]) {
        DB::table('loan_installments')->insert(['loan_id' => $loanId, 'installment_number' => $no, 'due_date' => "2027-0{$no}-28",
            'principal_amount' => 100_000, 'interest_amount' => 1_000, 'total_amount' => 101_000, 'paid_principal' => $pp,
            'paid_interest' => $pi, 'status' => $st, 'created_at' => $now, 'updated_at' => $now]);
    }
    DB::table('payments')->insert(['loan_id' => $loanId, 'loan_installment_id' => 1, 'user_id' => 1, 'payment_type' => 'installment',
        'amount' => 101_000, 'payment_date' => '2027-02-10', 'paid_at' => '2027-02-10 08:00:00', 'created_at' => $now, 'updated_at' => $now]);

    $w = DB::table('savings')->insertGetId(['user_id' => 1, 'type' => 'wajib', 'balance' => 150_000, 'created_at' => $now, 'updated_at' => $now]);
    $s = DB::table('savings')->insertGetId(['user_id' => 1, 'type' => 'sukarela', 'balance' => 50_000, 'created_at' => $now, 'updated_at' => $now]);
    foreach ([[$w, 'deposit', 150_000, 'iuran'], [$s, 'deposit', 60_000, 'setor'], [$s, 'withdrawal', 10_000, 'tarik'], [$s, 'adjustment', 5_000, 'koreksi']] as [$sid, $type, $amt, $desc]) {
        DB::table('saving_transactions')->insert(['savings_id' => $sid, 'user_id' => 1, 'type' => $type, 'amount' => $amt,
            'description' => $desc, 'created_at' => '2027-01-15 09:00:00', 'updated_at' => $now]);
    }

    $first = LedgerBackfill::run('auto');
    expect($first['pinjaman'])->toBe(1)->and($first['angsuran'])->toBe(1)->and($first['simpanan'])->toBe(3)
        ->and($first['dilewati_koreksi'])->toBe(1)->and($first['modal_awal'])->toBeGreaterThan(0);

    expect(bal('kas'))->toBeGreaterThanOrEqual(0);

    $rec = ReportService::rekonsiliasi();
    expect($rec['rows'][0]['buku_besar'])->toBe(200_000)->and($rec['rows'][0]['ok'])->toBeTrue()
        ->and($rec['rows'][1]['ok'])->toBeTrue()->and($rec['rows'][2]['ok'])->toBeTrue();
    // simpanan sukarela: koreksi 5.000 belum terjurnal -> selisih terlihat jelas, tidak disembunyikan
    expect($rec['rows'][3]['ok'])->toBeTrue()->and($rec['adjustments'])->toBe(1);

    $count = Journal::count();
    $second = LedgerBackfill::run('auto');
    expect(Journal::count())->toBe($count)->and(array_sum($second))->toBe(array_sum(['dilewati_koreksi' => 1] + array_fill_keys(array_keys($second), 0)));
    expect(ReportService::neraca()['balanced'])->toBeTrue();
});
