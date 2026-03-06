<?php

use App\Http\Controllers\Admin\DashboardApiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminDashboardController;

Route::prefix('dashboard')
    ->middleware('auth:sanctum')
    ->group(function () {

        Route::get('/summary', [DashboardApiController::class,'summary']);
        Route::get('/financial', [DashboardApiController::class,'financial']);
        Route::get('/risk', [DashboardApiController::class,'risk']);
        Route::get('/shu', [DashboardApiController::class,'shu']);
        Route::get('/member-analytics', [DashboardApiController::class,'memberAnalytics']);
});

