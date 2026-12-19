<?php

use App\Models\AiNewsProviderConfig;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ai-newsroom:scan-sources')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('articles:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

Schedule::command('social:dispatch-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

Schedule::command('newsletter:dispatch-campaigns')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();

Schedule::call(function () {
    AiNewsProviderConfig::query()->update(['current_month_spend_usd' => 0]);
})->monthlyOn(1, '00:05');
