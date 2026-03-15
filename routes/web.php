<?php

use Illuminate\Support\Facades\Route;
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

Route::get('/', fn() => redirect()->route('login'));

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {

    // ── Dashboard ───────────────────────────────────────────────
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

    // ── Anggota ─────────────────────────────────────────────────
    Route::prefix('anggota')->name('anggota.')->group(function () {

        // API prefix HARUS di atas /{anggota}
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/',                               [AnggotaApiController::class, 'list'])               ->name('list');
            Route::get('/{anggota}/detail',              [AnggotaApiController::class, 'show'])               ->name('show');
            Route::get('/{anggota}/loans',               [AnggotaApiController::class, 'loans'])              ->name('loans');
            Route::get('/{anggota}/saving-transactions', [AnggotaApiController::class, 'savingTransactions']) ->name('saving-transactions');
        });

        Route::get('/',            [AnggotaController::class, 'index'])  ->name('index');
        Route::post('/',           [AnggotaController::class, 'store'])  ->name('store');
        Route::put('/{anggota}',   [AnggotaController::class, 'update']) ->name('update');
        Route::delete('/{anggota}',[AnggotaController::class, 'destroy'])->name('destroy');
        Route::get('/{anggota}',   [AnggotaController::class, 'show'])   ->name('show'); // wildcard terakhir
    });

    // ── Pinjaman ────────────────────────────────────────────────
    Route::prefix('pinjaman')->name('pinjaman.')->group(function () {

        // API prefix HARUS di atas /{pinjaman}
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/',                        [LoanApiController::class, 'list'])         ->name('list');
            Route::get('/members',                 [LoanApiController::class, 'members'])      ->name('members');
            Route::get('/{pinjaman}/installments', [LoanApiController::class, 'installments']) ->name('installments');
            Route::get('/{pinjaman}/payments',     [LoanApiController::class, 'payments'])     ->name('payments');
        });

        Route::get('/',  [LoanController::class, 'index'])->name('index');
        Route::post('/', [LoanController::class, 'store'])->name('store');

        // Actions sebelum wildcard show
        Route::post('/{pinjaman}/approve', [LoanApprovalController::class, 'approve'])->name('approve');
        Route::post('/{pinjaman}/reject',  [LoanApprovalController::class, 'reject']) ->name('reject');
        Route::post('/{pinjaman}/payment', [PaymentController::class, 'store'])       ->name('payment.store');
        Route::get('/{pinjaman}/settle-preview', [PaymentController::class, 'previewSettle'])->name('settle.preview');
        Route::post('/{pinjaman}/settle',  [PaymentController::class, 'settle'])      ->name('settle');
        Route::get('/{pinjaman}/print',    [LoanController::class, 'print'])          ->name('print');

        Route::get('/{pinjaman}', [LoanController::class, 'show'])->name('show'); // wildcard terakhir
    });

    // ── Simpanan ────────────────────────────────────────────────
    Route::prefix('simpanan')->name('simpanan.')->group(function () {

        // API prefix HARUS di atas /{simpanan}
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/summary',                   [SimpananApiController::class, 'summary'])      ->name('summary');
            Route::get('/list',                      [SimpananApiController::class, 'list'])          ->name('list');
            Route::get('/{simpanan}/transactions',   [SimpananApiController::class, 'transactions'])  ->name('transactions');
            Route::get('/{simpanan}/profit-history', [SimpananApiController::class, 'profitHistory']) ->name('profit-history');
        });

        // Static routes sebelum wildcard
        Route::get('/',       [SimpananController::class,  'index'])  ->name('index');
        Route::get('/export', [SimpananController::class,  'export']) ->name('export');
        Route::get('/rate',   [SavingRateController::class,'index'])  ->name('rate.index');

        Route::post('/rate/store',      [SavingRateController::class, 'store'])     ->name('rate.store');
        Route::post('/rate/preview',    [SavingRateController::class, 'preview'])   ->name('rate.preview');
        Route::post('/rate/distribute', [SavingRateController::class, 'distribute'])->name('rate.distribute');

        // Actions sebelum wildcard show
        Route::post('/{simpanan}/deposit',  [SimpananController::class, 'deposit'])  ->name('deposit');
        Route::post('/{simpanan}/withdraw', [SimpananController::class, 'withdraw']) ->name('withdraw');
        Route::post('/{simpanan}/adjust',   [SimpananController::class, 'adjust'])   ->name('adjust');

        Route::get('/{simpanan}', [SimpananController::class, 'show'])->name('show'); // wildcard terakhir
    });

    // ── SHU ─────────────────────────────────────────────────────
    Route::prefix('shu')->name('shu.')->group(function () {
        Route::get('/',       [ShuController::class, 'index'])  ->name('index');
        Route::get('/create', [ShuController::class, 'create']) ->name('create');
        Route::post('/',      [ShuController::class, 'store'])  ->name('store');

        Route::get('/{shu}/export',              [ShuController::class, 'export'])         ->name('export');
        Route::get('/{shu}/preview',             [ShuController::class, 'preview'])        ->name('preview');
        Route::get('/{shu}/slip/{distribution}', [ShuController::class, 'slip'])           ->name('slip');
        Route::post('/{shu}/calculate',          [ShuController::class, 'calculate'])      ->name('calculate');
        Route::post('/{shu}/distribute',         [ShuController::class, 'distribute'])     ->name('distribute');
        Route::post('/{shu}/income',             [ShuController::class, 'addOtherIncome']) ->name('income.add');
        Route::delete('/{shu}/income/{income}',  [ShuController::class, 'deleteOtherIncome'])->name('income.delete');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/{shu}/distributions', [ShuApiController::class, 'distributions'])->name('distributions');
            Route::get('/{shu}/other-incomes', [ShuApiController::class, 'otherIncomes']) ->name('other-incomes');
        });

        Route::get('/{shu}', [ShuController::class, 'show'])->name('show');
    });

});

require __DIR__ . '/auth.php';