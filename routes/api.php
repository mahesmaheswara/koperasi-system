<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| File ini dikosongkan karena semua AJAX endpoint dashboard sudah
| didefinisikan di web.php dengan middleware session auth biasa.
|
| Alasan:
| - Project ini berbasis Laravel Blade (bukan SPA)
| - AJAX call dari dashboard.js adalah same-origin (tidak butuh Sanctum)
| - auth:sanctum untuk session-based app justru menyebabkan 401 Unauthenticated
|
| Jika ke depan dibutuhkan API publik / mobile app, tambahkan di sini
| dengan Sanctum token authentication yang proper.
|--------------------------------------------------------------------------
*/

// Placeholder — user info via API jika dibutuhkan nanti
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
