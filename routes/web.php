<?php

use Illuminate\Support\Facades\Route;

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
| Authenticated User
|--------------------------------------------------------------------------
*/

Route::middleware(['auth','verified'])->group(function(){

    Route::get('/dashboard', function(){
        return view('dashboard');
    })->name('dashboard');

});

/*
|--------------------------------------------------------------------------
| Admin Panel
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth','admin'])
    ->group(function(){

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function(){
        return view('admin.dashboard.index');
    })->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Anggota
    |--------------------------------------------------------------------------
    */

    Route::resource('anggota', \App\Http\Controllers\Admin\AnggotaController::class);


    /*
    |--------------------------------------------------------------------------
    | Simpanan
    |--------------------------------------------------------------------------
    */

    Route::resource('simpanan', \App\Http\Controllers\Admin\SimpananController::class);


    /*
    |--------------------------------------------------------------------------
    | Pinjaman
    |--------------------------------------------------------------------------
    */

    Route::resource('pinjaman', \App\Http\Controllers\Admin\PinjamanController::class);


    /*
    |--------------------------------------------------------------------------
    | Loan Approval
    |--------------------------------------------------------------------------
    */

    Route::post(
        'pinjaman/{pinjaman}/approve',
        [\App\Http\Controllers\Admin\LoanApprovalController::class, 'approve']
    )->name('pinjaman.approve');


    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    */

    Route::get(
        'pinjaman/{pinjaman}/payment',
        [\App\Http\Controllers\Admin\PaymentController::class, 'create']
    )->name('pinjaman.payment');

    Route::post(
        'pinjaman/{pinjaman}/payment',
        [\App\Http\Controllers\Admin\PaymentController::class, 'store']
    )->name('pinjaman.payment.store');

});

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';