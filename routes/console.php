<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Закрытие очереди в полночь по местному времени учреждения.
Schedule::command('tickets:close-day')
    ->dailyAt('00:00')
    ->timezone(config('tickets.timezone'));
