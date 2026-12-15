<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$mode = getenv('MODERATION_EXPIRY_MODE') ?: 'off';
if ($mode === 'qa') {
    $taskId = filter_var(getenv('MODERATION_EXPIRY_TASK_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $appealId = filter_var(getenv('MODERATION_EXPIRY_APPEAL_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($taskId && $appealId) {
        Schedule::command('moderation:release-expired', ['--task-id' => $taskId, '--appeal-id' => $appealId])
            ->everyMinute()->withoutOverlapping();
    }
} elseif ($mode === 'all' || ! getenv('RAILWAY_ENVIRONMENT_ID')) {
    Schedule::command('moderation:release-expired')->everyMinute()->withoutOverlapping();
}

if (config('rejected_recipes.purge_enabled')) {
    Schedule::command('moderation:purge-rejected-versions')->everyMinute()->withoutOverlapping();
}
