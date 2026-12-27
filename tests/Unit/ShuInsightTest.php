<?php

/*
 * Tes dashboard SHU / simulator / kontrol (ShuInsightService, ShuSimulator) di SQLite in-memory.
 */

use App\Models\ShuDistribution;
use App\Models\ShuPeriod;
use App\Services\Ledger\LedgerPosting;
use App\Services\Ledger\LedgerService;
use App\Services\Shu\ShuInsightService;
use App\Services\Shu\ShuSimulator;
use App\Services\ShuService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

beforeEach(function () {
    foreach (['journal_lines', 'journals', 'fiscal_years', 'accounts', 'loan_installments', 'loans', 'savings',
              'shu_distributions', 'shu_other_incomes', 'shu_periods', 'users'] as $t) {
        Schema::dropIfExists($t);
    }
    Schema::create('users', function (Blueprint $t) {
        $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable();
        $t->string('role')->default('member'); $t->boolean('is_active')->default(true);
    });
    Schema::create('savings', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('user_id'); $t->string('type')->default('sukarela');
        $t->decimal('balance', 15, 2)->default(0); $t->string('status')->default('active'); $t->timestamps();
    });
    Schema::create('loans', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->timestamps(); });
    Schema::create('loan_installments', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('loan_id'); $t->string('status')->default('unpaid');
        $t->unsignedBigInteger('paid_principal')->default(0); $t->unsignedBigInteger('paid_interest')->default(0);
        $t->timestamp('paid_at')->nullable(); $t->timestamps();
    });
    Schema::create('shu_periods', function (Blueprint $t) {
        $t->id(); $t->smallInteger('year')->unique(); $t->date('period_start'); $t->date('period_end');
        foreach (['income_interest', 'income_other', 'operational_cost', 'total_income', 'total_shu', 'dana_modal', 'dana_usaha',
                  'dana_cadangan', 'total_simpanan_anggota', 'total_pinjaman_anggota'] as $c) { $t->decimal($c, 15, 2)->default(0); }
        $t->decimal('pct_modal', 5, 2)->default(40); $t->decimal('pct_usaha', 5, 2)->default(40); $t->decimal('pct_cadangan', 5, 2)->default(20);
        $t->string('status')->default('draft'); $t->text('notes')->nullable();
        foreach (['created_by', 'calculated_by', 'distributed_by'] as $c) { $t->unsignedBigInteger($c)->nullable(); }
        $t->timestamp('calculated_at')->nullable(); $t->timestamp('distributed_at')->nullable(); $t->timestamps();
    });
    Schema::create('shu_other_incomes', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('shu_period_id'); $t->string('description'); $t->decimal('amount', 15, 2);
        $t->unsignedBigInteger('created_by')->nullable(); $t->timestamps();
    });
    Schema::create('shu_distributions', function (Blueprint $t) {
        $t->id(); $t->unsignedBigInteger('shu_period_id'); $t->unsignedBigInteger('user_id');
        foreach (['simpanan_total', 'pinjaman_total', 'shu_modal', 'shu_usaha', 'shu_total', 'pph_amount', 'shu_net', 'pph_rate'] as $c) { $t->decimal($c, 15, 2)->default(0); }
        $t->decimal('bobot_modal', 10, 8)->default(0); $t->decimal('bobot_usaha', 10, 8)->default(0);
        $t->string('status')->default('pending'); $t->string('paid_method')->nullable();
        $t->timestamp('paid_at')->nullable(); $t->unsignedBigInteger('paid_by')->nullable(); $t->timestamps();
    });
    (require database_path('migrations/2026_12_25_000001_create_ledger_tables.php'))->up();
    LedgerService::clearCache();
    Carbon::setTestNow('2027-03-10 09:00:00');
});

afterEach(fn () => Carbon::setTestNow());

function period(array $o = []): ShuPeriod
{
    return ShuPeriod::create($o + [
        'year' => 2026, 'period_start' => '2026-01-01', 'period_end' => '2026-12-31',
        'income_interest' => 1_000_000, 'income_other' => 0, 'operational_cost' => 0,
        'pct_modal' => 40, 'pct_usaha' => 40, 'pct_cadangan' => 20,
    ]);
}

function dist(ShuPeriod $p, int $userId, int $gross, string $status = 'pending', ?int $net = null, int $pph = 0): ShuDistribution
{
    DB::table('users')->insertOrIgnore(['id' => $userId, 'name' => "U{$userId}", 'email' => "u{$userId}@x.id"]);

    return ShuDistribution::create([
        'shu_period_id' => $p->id, 'user_id' => $userId, 'shu_total' => $gross, 'pph_amount' => $pph,
        'shu_net' => $net ?? ($gross - $pph), 'status' => $status, 'paid_at' => $status === 'paid' ? now() : null,
        'bobot_modal' => 0.25, 'bobot_usaha' => 0.25,
    ]);
}

it('alur dana mode persentase: pos, dana anggota, dan margin benar', function () {
    $p = period(['income_interest' => 900_000, 'income_other' => 200_000, 'operational_cost' => 100_000]);
    $f = app(ShuInsightService::class)->flow($p);

    expect($f['mode'])->toBe('pct')
        ->and($f['total_income'])->toBe(1_100_000)
        ->and($f['shu'])->toBe(1_000_000)
        ->and(array_column($f['pos'], 'amount'))->toBe([400_000, 400_000, 200_000])
        ->and($f['member_pool'])->toBe(800_000)
        ->and($f['unallocated'])->toBe(0)
        ->and($f['pct_sum'])->toBe(100.0)
        ->and($f['cost_ratio'])->toBe(9.1)
        ->and($f['margin'])->toBe(90.9);
});

it('alur dana mode buku besar memakai pos 40/25/25/10 dan jumlahnya sama dengan SHU kotor', function () {
    $p = period(['pct_modal' => 0, 'pct_usaha' => 40, 'pct_cadangan' => 25, 'income_interest' => 1_425_000]);
    $f = app(ShuInsightService::class)->flow($p);

    expect($f['mode'])->toBe('pools')
        ->and(array_column($f['pos'], 'amount'))->toBe([570_000, 356_250, 356_250, 142_500])
        ->and(array_sum(array_column($f['pos'], 'amount')))->toBe(1_425_000)
        ->and($f['member_pool'])->toBe(570_000);
});

it('statistik penerima: rata-rata, median, konsentrasi, Gini, dan status bayar', function () {
    $p = period();
    foreach ([400, 300, 200, 100] as $i => $v) { dist($p, $i + 1, $v * 1000, $i < 2 ? 'paid' : 'pending'); }
    dist($p, 5, 0);

    $s = app(ShuInsightService::class)->stats($p->distributions()->get(), 1_000_000);

    expect($s['members'])->toBe(5)->and($s['receiving'])->toBe(4)->and($s['zero'])->toBe(1)
        ->and($s['sum_gross'])->toBe(1_000_000)->and($s['rounding'])->toBe(0)
        ->and($s['avg_gross'])->toBe(250_000)->and($s['median_gross'])->toBe(250_000)
        ->and($s['max_gross'])->toBe(400_000)->and($s['min_gross'])->toBe(100_000)
        ->and($s['top10_count'])->toBe(1)->and($s['top10_share'])->toBe(40.0)
        ->and($s['gini'])->toBe(0.25)
        ->and($s['paid_count'])->toBe(2)->and($s['paid_net'])->toBe(700_000)->and($s['pending_count'])->toBe(2);

    $equal = app(ShuInsightService::class)->stats(collect(), 0);
    expect($equal['gini'])->toBe(0.0)->and($equal['avg_gross'])->toBe(0);
});

it('histogram menghitung semua anggota tepat satu kali', function () {
    $p = period();
    foreach ([0, 50_000, 120_000, 300_000, 700_000, 2_000_000] as $i => $v) { dist($p, $i + 1, $v); }

    $h = app(ShuInsightService::class)->histogram($p->distributions()->get());

    expect(array_sum(array_column($h, 'count')))->toBe(6)->and(array_column($h, 'count'))->toBe([1, 1, 1, 1, 1, 1]);
});

it('kontrol menandai baris netto tidak konsisten dan persentase pos salah', function () {
    $p = period(['pct_cadangan' => 30]);                       // 40+40+30 = 110%
    dist($p, 1, 100_000, 'pending', 95_000, 10_000);            // seharusnya 90.000

    $d = app(ShuInsightService::class)->dashboard($p->fresh());
    $status = collect($d['controls']['items'])->pluck('status', 'label');

    expect($status['Persentase pos berjumlah 100%'])->toBe('fail')
        ->and($status['Netto = bruto - PPh pada setiap baris'])->toBe('fail')
        ->and($d['controls']['fail'])->toBeGreaterThanOrEqual(2);
});

it('kontrol lolos pada data konsisten dan dana dibagi tidak melebihi dana anggota', function () {
    $p = period();
    dist($p, 1, 500_000, 'pending', 450_000, 50_000);
    dist($p, 2, 299_999, 'pending', 270_000, 29_999);           // sisa pembulatan 1 rupiah dari dana 800.000

    $d = app(ShuInsightService::class)->dashboard($p->fresh());
    $status = collect($d['controls']['items'])->pluck('status', 'label');

    expect($d['stats']['rounding'])->toBe(1)
        ->and($status['Jumlah dibagi tidak melebihi dana anggota'])->toBe('ok')
        ->and($status['Netto = bruto - PPh pada setiap baris'])->toBe('ok');
});

it('rekonsiliasi: SHU terbayar harus sama dengan jurnal pembayaran', function () {
    $p = period();
    $paid = dist($p, 1, 100_000, 'paid', 90_000, 10_000);
    $paid->update(['paid_method' => 'tunai']);

    // belum dijurnal -> gagal
    $before = collect(app(ShuInsightService::class)->dashboard($p->fresh())['controls']['items'])->pluck('status', 'label');
    expect($before->has('SHU terbayar = jurnal pembayaran'))->toBeFalse();   // ledger belum aktif: tidak diperiksa

    LedgerPosting::shuPaid($paid->refresh(), 'tunai');

    $d = app(ShuInsightService::class)->dashboard($p->fresh());
    $status = collect($d['controls']['items'])->pluck('status', 'label');

    expect($d['ledger']['active'])->toBeTrue()
        ->and($d['ledger']['paid']['gross'])->toBe(100_000)
        ->and($d['ledger']['paid']['pph'])->toBe(10_000)
        ->and($d['ledger']['paid']['net'])->toBe(90_000)
        ->and($status['SHU terbayar = jurnal pembayaran'])->toBe('ok')
        ->and($status['PPh terpotong = hutang PPh di jurnal'])->toBe('ok');

    // distribusi lain ditandai dibayar tanpa jurnal -> selisih terdeteksi
    dist($p, 2, 50_000, 'paid', 50_000, 0);
    $status = collect(app(ShuInsightService::class)->dashboard($p->fresh())['controls']['items'])->pluck('status', 'label');
    expect($status['SHU terbayar = jurnal pembayaran'])->toBe('fail');
});

it('banding tahun lalu menghitung selisih dan persen, dan kosong bila tidak ada pembanding', function () {
    $p = period(['income_interest' => 1_200_000]);
    $ins = app(ShuInsightService::class);
    expect($ins->compare($p, $ins->flow($p), $ins->stats(collect(), 0))['has'])->toBeFalse();

    period(['year' => 2025, 'income_interest' => 1_000_000, 'period_start' => '2025-01-01', 'period_end' => '2025-12-31']);
    $c = $ins->compare($p, $ins->flow($p), $ins->stats(collect(), 0));
    $row = collect($c['rows'])->firstWhere('label', 'Pendapatan jasa');

    expect($c['has'])->toBeTrue()->and($c['year'])->toBe(2025)
        ->and($row['delta'])->toBe(200_000)->and($row['pct'])->toBe(20.0);
});

it('simulator memakai rumus preview yang sama, tidak menyimpan apa pun, dan menunjukkan selisih vs tersimpan', function () {
    foreach ([1 => 300_000, 2 => 100_000] as $uid => $bal) {
        DB::table('users')->insert(['id' => $uid, 'name' => "M{$uid}", 'email' => "m{$uid}@x.id"]);
        DB::table('savings')->insert(['user_id' => $uid, 'type' => 'sukarela', 'balance' => $bal, 'created_at' => now(), 'updated_at' => now()]);
    }
    $p = period();
    $saved = ShuService::calculate($p, 1, 10);
    $before = ShuDistribution::count();
    $savedNet = (int) round((float) ShuDistribution::where('shu_period_id', $p->id)->sum('shu_net'));

    $same = app(ShuSimulator::class)->run($saved, ['pph_rate' => 10]);
    expect($same['sum_net'])->toBe($savedNet)->and($same['valid'])->toBeTrue()
        ->and($same['gainers'])->toBe([])->and($same['losers'])->toBe([]);

    // Skenario: cadangan 20% dipindah ke jasa modal (60/40/0 -> dana anggota naik)
    $more = app(ShuSimulator::class)->run($saved, ['pct_modal' => 60, 'pct_usaha' => 40, 'pct_cadangan' => 0, 'pph_rate' => 10]);
    expect($more['member_pool'])->toBe(1_000_000)->and($more['sum_net'])->toBeGreaterThan($savedNet)
        ->and(count($more['gainers']))->toBeGreaterThan(0)
        ->and($more['saved_sum_net'])->toBe($savedNet);

    $bad = app(ShuSimulator::class)->run($saved, ['pct_modal' => 50, 'pct_usaha' => 40, 'pct_cadangan' => 20]);
    expect($bad['valid'])->toBeFalse()->and($bad['pct_sum'])->toBe(110.0);

    expect(ShuDistribution::count())->toBe($before)                              // tidak menulis distribusi
        ->and((float) $saved->fresh()->pct_modal)->toBe(40.0);                   // periode asli tidak berubah
});

it('jejak audit berurutan waktu dan memuat pembuat, pendapatan lain, serta kalkulasi', function () {
    DB::table('users')->insert(['id' => 9, 'name' => 'Bendahara']);
    $p = period(['created_by' => 9]);
    DB::table('shu_other_incomes')->insert(['shu_period_id' => $p->id, 'description' => 'Denda', 'amount' => 25_000, 'created_by' => 9,
        'created_at' => now()->addMinute(), 'updated_at' => now()->addMinute()]);
    $p->update(['calculated_at' => now()->addMinutes(2), 'calculated_by' => 9]);

    $a = app(ShuInsightService::class)->dashboard($p->fresh())['audit'];

    expect(array_column($a, 'what'))->toBe(['Periode dibuat', 'Pendapatan lain ditambahkan', 'SHU dikalkulasi'])
        ->and($a[0]['by'])->toBe('Bendahara')->and($a[1]['detail'])->toContain('Denda');
});
