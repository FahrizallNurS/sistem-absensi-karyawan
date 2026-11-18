<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Draft pendaftaran karyawan yang ditinggalkan dibersihkan setiap jam.
Schedule::command('employees:purge-expired-drafts')->hourly();

Schedule::command('notifications:prune')->daily();

Schedule::command('attendance:finalize')
    ->dailyAt('00:05')
    ->timezone(config('attendance.mobile.timezone'))
    ->withoutOverlapping();

Schedule::command('attendance:auto-checkout')
    ->everyTenMinutes()
    ->timezone(config('attendance.mobile.timezone'))
    ->withoutOverlapping();