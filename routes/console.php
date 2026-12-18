<?php

use App\Services\CustomerSeatSelection;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Example built-in command
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::call(fn () => app(CustomerSeatSelection::class)->expireExpiredSeatHolds())
    ->name('expire-seat-holds')
    ->everyMinute();