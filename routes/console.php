<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Scheduling\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

app(Schedule::class)->command('hostel:raise-dues --limit=100')->dailyAt('02:00');
app(Schedule::class)->command('hostel:raise-bills --limit=100')->dailyAt('02:30');
app(Schedule::class)->command('transport:raise-dues --limit=100')->dailyAt('03:00');
app(Schedule::class)->command('transport:raise-bills --limit=100')->dailyAt('03:30');
