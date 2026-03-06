<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\UltraDemo;
/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
*/

Schedule::command('loan:sync-overdue')->everyMinute();
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
Artisan::command('demo:ultra', function () {
    $this->call(\App\Console\Commands\UltraDemo::class);
});
})->purpose('Display an inspiring quote');
