<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-06: Extracción automatizada programada diaria
Schedule::command('ingesta:ejecutar')->dailyAt('06:00')->withoutOverlapping();
