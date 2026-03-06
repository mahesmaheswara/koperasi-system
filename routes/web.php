<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardApiController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\LoanApprovalController;

/*
|--------------------------------------------------------------------------
| Landing Page
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| User Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth','admin'])
    ->group(function(){

    /*
    |--------------------------------------------------------------------------
    | Dashboard Views
    |--------------------------------------------------------------------------
    */

    Route::prefix('dashboard')->group(function(){

        Route::get('/', fn() => view('admin.dashboard.overview'))
            ->name('dashboard');

        Route::get('/financial', fn() => view('admin.dashboard.financial'))
            ->name('dashboard.financial');

        Route::get('/risk', fn() => view('admin.dashboard.risk'))
            ->name('dashboard.risk');

        Route::get('/shu', fn() => view('admin.dashboard.shu'))
            ->name('dashboard.shu');

        Route::get('/member', fn() => view('admin.dashboard.member-analytic'))
            ->name('dashboard.member');

        /*
        |--------------------------------------------------------------------------
        | Dashboard API
        |--------------------------------------------------------------------------
        */

        Route::get('/summary', [DashboardApiController::class,'summary']);
        Route::get('/loan-status-chart', [DashboardApiController::class,'loanStatusChart']);
        Route::get('/top-loans', [DashboardApiController::class,'topLoans']);
        Route::get('/monthly-loans', [DashboardApiController::class,'monthlyLoans']);
        Route::get('/monthly-savings', [DashboardApiController::class,'monthlySavings']);
        Route::get('/income-distribution', [DashboardApiController::class,'incomeDistribution']);
        Route::get('/top-members', [DashboardApiController::class,'topMembers']);
    });

    /*
    |--------------------------------------------------------------------------
    | Loan Management
    |--------------------------------------------------------------------------
    */

    Route::resource('loans', LoanController::class);

    Route::post('loans/{loan}/approve',
        [LoanApprovalController::class, 'approve']
    )->name('loans.approve');

    /*
    |--------------------------------------------------------------------------
    | Payment Routes (Single Source)
    |--------------------------------------------------------------------------
    */

    Route::get('loans/{loan}/payment',
        [PaymentController::class, 'create']
    )->name('loans.payment');

    Route::post('loans/{loan}/payment',
        [PaymentController::class, 'store']
    )->name('loans.payment.store');

    /*
    |--------------------------------------------------------------------------
    | Print
    |--------------------------------------------------------------------------
    */

    Route::get('loans/{loan}/print',
        [LoanController::class, 'print']
    )->name('loans.print');
});

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';