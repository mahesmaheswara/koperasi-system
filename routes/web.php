<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DashboardApiController;
use App\Http\Controllers\Admin\AnggotaController;
use App\Http\Controllers\Admin\AnggotaApiController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\LoanApiController;
use App\Http\Controllers\Admin\LoanApprovalController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SimpananController;
use App\Http\Controllers\Admin\SimpananApiController;
use App\Http\Controllers\Admin\SavingRateController;
use App\Http\Controllers\Admin\ShuController;
use App\Http\Controllers\Admin\ShuApiController;
use App\Http\Controllers\Admin\PembukuanController;
use App\Http\Controllers\Member\MemberController;

// ── Landing page (publik) ─────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/api/public/stats', [\App\Http\Controllers\PublicStatsController::class, 'stats'])->name('public.stats');

// ── ADMIN routes ──────────────────────────────────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('dashboard/api')->name('dashboard.')->controller(DashboardApiController::class)
        ->group(function () {
            Route::get('/summary',         'summary')        ->name('summary');
            Route::get('/financial-chart', 'financialChart') ->name('financial-chart');
            Route::get('/insight-chart',   'insightChart')   ->name('insight-chart');
            Route::get('/due-this-week',   'dueThisWeek')    ->name('due-this-week');
            Route::get('/loan-status',     'loanStatus')     ->name('loan-status');
            Route::get('/online-requests', 'onlineRequests') ->name('online-requests');
            Route::get('/alerts',          'alerts')         ->name('alerts');
            Route::get('/aging',           'aging')          ->name('aging');
        });

    // Anggota
    Route::prefix('anggota')->name('anggota.')->group(function () {

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/',                               [AnggotaApiController::class, 'list'])               ->name('list');
            Route::get('/{anggota}/detail',              [AnggotaApiController::class, 'show'])               ->name('show');
            Route::get('/{anggota}/loans',               [AnggotaApiController::class, 'loans'])              ->name('loans');
            Route::get('/{anggota}/saving-transactions', [AnggotaApiController::class, 'savingTransactions']) ->name('saving-transactions');
        });

        Route::get('/',        [AnggotaController::class, 'index'])  ->name('index');
        Route::post('/',       [AnggotaController::class, 'store'])  ->name('store');
        Route::get('/export',  [AnggotaController::class, 'export']) ->name('export');
        Route::put('/{anggota}',   [AnggotaController::class, 'update']) ->name('update');
        Route::delete('/{anggota}',[AnggotaController::class, 'destroy'])->name('destroy');

        Route::post('/{anggota}/approve',        [\App\Http\Controllers\Admin\AdminApprovalController::class, 'approve'])       ->name('approve');
        Route::post('/{anggota}/reject',         [\App\Http\Controllers\Admin\AdminApprovalController::class, 'reject'])        ->name('reject');
        Route::post('/{anggota}/reset-password', [\App\Http\Controllers\Admin\AdminApprovalController::class, 'resetPassword']) ->name('reset-password');
        Route::post('/{anggota}/toggle-active',  [\App\Http\Controllers\Admin\AdminApprovalController::class, 'toggleActive'])  ->name('toggle-active');

        Route::get('/{anggota}',   [AnggotaController::class, 'show'])   ->name('show'); // wildcard terakhir
    });

    // Pinjaman
    Route::prefix('pinjaman')->name('pinjaman.')->group(function () {

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/',                        [LoanApiController::class, 'list'])         ->name('list');
            Route::get('/members',                 [LoanApiController::class, 'members'])      ->name('members');
            Route::get('/simulate',                [LoanController::class,    'simulate'])     ->name('simulate');
            Route::get('/{pinjaman}/installments', [LoanApiController::class, 'installments']) ->name('installments');
            Route::get('/{pinjaman}/payments',     [LoanApiController::class, 'payments'])     ->name('payments');
        });

        Route::get('/',       [LoanController::class, 'index'])  ->name('index');
        Route::post('/',      [LoanController::class, 'store'])  ->name('store');
        Route::get('/export', [LoanController::class, 'export']) ->name('export');

        Route::post('/{pinjaman}/approve',       [LoanApprovalController::class, 'approve'])      ->name('approve');
        Route::post('/{pinjaman}/reject',        [LoanApprovalController::class, 'reject'])       ->name('reject');
        Route::post('/{pinjaman}/payment',       [PaymentController::class,      'store'])        ->name('payment.store');
        Route::get('/{pinjaman}/settle-preview', [PaymentController::class,      'previewSettle'])->name('settle.preview');
        Route::post('/{pinjaman}/settle',        [PaymentController::class,      'settle'])       ->name('settle');
        Route::get('/{pinjaman}/print',          [LoanController::class,         'print'])        ->name('print');
        Route::get('/{pinjaman}',                [LoanController::class,         'show'])         ->name('show'); // wildcard terakhir
    });

    // Simpanan — pakai struktur versi ASLI (lebih lengkap)
    Route::prefix('simpanan')->name('simpanan.')->group(function () {

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/summary',                   [SimpananApiController::class, 'summary'])      ->name('summary');
            Route::get('/list',                      [SimpananApiController::class, 'list'])          ->name('list');
            Route::get('/{simpanan}/transactions',   [SimpananApiController::class, 'transactions'])  ->name('transactions');
            Route::get('/{simpanan}/profit-history', [SimpananApiController::class, 'profitHistory']) ->name('profit-history');
        });

        Route::get('/',       [SimpananController::class,   'index'])  ->name('index');
        Route::get('/export', [SimpananController::class,   'export']) ->name('export');
        Route::get('/rate',   [SavingRateController::class, 'index'])  ->name('rate.index');

        Route::post('/rate/store',      [SavingRateController::class, 'store'])     ->name('rate.store');
        Route::post('/rate/preview',    [SavingRateController::class, 'preview'])   ->name('rate.preview');
        Route::post('/rate/distribute', [SavingRateController::class, 'distribute'])->name('rate.distribute');

        Route::post('/{simpanan}/deposit',             [SimpananController::class, 'deposit'])            ->name('deposit');
        Route::post('/{simpanan}/withdraw',            [SimpananController::class, 'withdraw'])           ->name('withdraw');
        Route::post('/{simpanan}/adjust',              [SimpananController::class, 'adjust'])             ->name('adjust');
        Route::get('/{simpanan}/export-transactions',  [SimpananController::class, 'exportTransactions']) ->name('export-transactions');

        Route::get('/{simpanan}', [SimpananController::class, 'show'])->name('show'); // wildcard terakhir
    });

    // SHU — pakai struktur versi ASLI (lebih lengkap)
    Route::prefix('shu')->name('shu.')->group(function () {

        Route::get('/',       [ShuController::class, 'index'])  ->name('index');
        Route::get('/create', [ShuController::class, 'create']) ->name('create');
        Route::post('/',      [ShuController::class, 'store'])  ->name('store');

        Route::get('/{shu}/export',              [ShuController::class, 'export'])          ->name('export');
        Route::get('/{shu}/laporan',             [ShuController::class, 'laporan'])         ->name('laporan');
        Route::post('/{shu}/simulate',           [ShuController::class, 'simulate'])        ->name('simulate');
        Route::get('/{shu}/preview',             [ShuController::class, 'preview'])         ->name('preview');
        Route::get('/{shu}/slip/{distribution}', [ShuController::class, 'slip'])            ->name('slip');
        Route::post('/{shu}/sync-ledger',        [ShuController::class, 'syncLedger'])      ->name('sync-ledger');
        Route::post('/{shu}/calculate',          [ShuController::class, 'calculate'])       ->name('calculate');
        Route::post('/{shu}/distribute',         [ShuController::class, 'distribute'])      ->name('distribute');
        Route::post('/{shu}/income',             [ShuController::class, 'addOtherIncome'])  ->name('income.add');
        Route::delete('/{shu}/income/{income}',  [ShuController::class, 'deleteOtherIncome'])->name('income.delete');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/{shu}/distributions', [ShuApiController::class, 'distributions'])->name('distributions');
            Route::get('/{shu}/other-incomes', [ShuApiController::class, 'otherIncomes']) ->name('other-incomes');
        });

        Route::get('/{shu}', [ShuController::class, 'show'])->name('show'); // wildcard terakhir
    });

    // Pembukuan: jurnal, buku besar, neraca, PHU/laba rugi, tutup buku, rekonsiliasi
    Route::prefix('pembukuan')->name('pembukuan.')->controller(PembukuanController::class)->group(function () {
        Route::get('/',                      'index')       ->name('index');
        Route::get('/jurnal',                'jurnal')      ->name('jurnal');
        Route::get('/jurnal/buat',           'create')      ->name('create');
        Route::post('/jurnal',               'store')       ->name('store');
        Route::get('/jurnal/{journal}',      'show')        ->name('show');
        Route::post('/jurnal/{journal}/balik','reverse')    ->name('reverse');
        Route::get('/buku-besar',            'bukuBesar')   ->name('buku-besar');
        Route::get('/neraca',                'neraca')      ->name('neraca');
        Route::get('/neraca-saldo',          'neracaSaldo') ->name('neraca-saldo');
        Route::get('/laba-rugi',             'labaRugi')    ->name('laba-rugi');
        Route::post('/tutup-buku',           'tutupBuku')   ->name('tutup');
        Route::post('/buka-buku',            'bukaBuku')    ->name('buka');
        Route::get('/rekonsiliasi',          'rekonsiliasi')->name('rekonsiliasi');
    });

});

// ── MEMBER routes ─────────────────────────────────────────────────────────
Route::middleware(['auth', 'member'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard',        [MemberController::class, 'dashboard'])     ->name('dashboard');
    Route::get('/simpanan',         [MemberController::class, 'simpanan'])      ->name('simpanan');
    Route::get('/pinjaman',         [MemberController::class, 'pinjaman'])      ->name('pinjaman');
    Route::get('/pinjaman/{loan}',  [MemberController::class, 'pinjamanDetail'])->name('pinjaman.detail');
    Route::get('/profile',          [MemberController::class, 'profile'])       ->name('profile');
    Route::put('/profile',          [MemberController::class, 'updateProfile']) ->name('profile.update');
    Route::put('/profile/password', [MemberController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [MemberController::class, 'updateAvatar'])->name('profile.avatar');
});

require __DIR__ . '/auth.php';