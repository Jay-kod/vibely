<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\QueueWorkerHealthHeartbeat;
use App\Models\SystemHealthHeartbeat;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('stems:cleanup-expired')->hourly();
Schedule::command('billing:sync-entitlements')->hourly();
Schedule::command('system:health-heartbeat')->everyMinute()->withoutOverlapping(2);

Artisan::command('system:health-heartbeat', function (): void {
    SystemHealthHeartbeat::updateOrCreate(
        ['component' => 'scheduler'],
        ['last_seen_at' => now()]
    );

    QueueWorkerHealthHeartbeat::dispatch('default')->onQueue('default');
    QueueWorkerHealthHeartbeat::dispatch('stem-worker')->onQueue('stems');
})->purpose('Record scheduler and queue-worker health heartbeats');
