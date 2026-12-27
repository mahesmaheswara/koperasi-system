<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
| Command di app/Console/Commands (mis. demo:ultra) terdaftar otomatis.
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkron status overdue sekali sehari (sebelumnya: command tidak ada & dijadwalkan tiap menit).
Schedule::command('loan:sync-overdue')->dailyAt('01:00')->withoutOverlapping();
