<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sesuai proposal: kembalikan slot yang masa pesannya habis tiap menit.
Schedule::command('smartpark:release-expired')->everyMinute();
