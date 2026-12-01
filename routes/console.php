<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// F-09：毎朝8時（日本時間）に、予測日をむかえた植物をLINEで通知する
Schedule::command('line:notify-due')
    ->dailyAt('08:00')
    ->timezone('Asia/Tokyo');
