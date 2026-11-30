<?php

use App\Models\AnalyticsEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [AnalyticsEvent::class]])->daily();
