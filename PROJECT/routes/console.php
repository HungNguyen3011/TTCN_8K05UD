<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('moderation:release-expired')->everyMinute()->withoutOverlapping();

if (config('rejected_recipes.purge_enabled')) {
    Schedule::command('moderation:purge-rejected-versions')->everyMinute()->withoutOverlapping();
}
