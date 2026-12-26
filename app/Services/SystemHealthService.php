<?php

namespace App\Services;

use App\Models\SystemHealthHeartbeat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SystemHealthService
{
    private const QUEUE_BACKLOG_WARNING_THRESHOLD = 100;

    private const HEARTBEAT_MAX_AGE_MINUTES = 4;

    public function snapshot(): array
    {
        $checks = [
            'application' => [
                'label' => 'Application',
                'status' => 'healthy',
                'message' => 'The admin dashboard is responding.',
                'impact' => 'The application can serve authenticated requests.',
                'fix' => null,
            ],
            'database' => $this->probe('database', 'Database', function (): array {
                DB::selectOne('SELECT 1');

                return ['message' => 'Database connection responds.'];
            }, 'Database settings and service availability determine whether user and admin data can be read or saved.', 'Verify DB_* environment settings and that the configured database server is running.'),
            'cache' => $this->probe('cache', 'Cache', function (): array {
                $store = Cache::store();
                $key = 'system-health:' . Str::uuid();
                $store->put($key, 'ok', now()->addSeconds(10));

                if ($store->get($key) !== 'ok') {
                    throw new RuntimeException('Cache probe value could not be read.');
                }

                $store->forget($key);

                return [
                    'message' => 'Cache store responds.',
                    'metrics' => ['driver' => config('cache.default')],
                ];
            }, 'Cache is used for sessions, provider tokens, and request throttling.', 'Verify CACHE_STORE and Redis availability/credentials, then clear stale application cache if configuration changed.'),
            'storage' => $this->probe('storage', 'Storage', function (): array {
                foreach (['local', 'public'] as $diskName) {
                    $disk = Storage::disk($diskName);
                    $path = 'system-health/' . Str::uuid() . '.tmp';

                    try {
                        if (!$disk->put($path, 'health-check')) {
                            throw new RuntimeException("The {$diskName} disk rejected a write.");
                        }
                    } finally {
                        $disk->delete($path);
                    }
                }

                return ['message' => 'Private and public storage are writable.'];
            }, 'Storage is required for card artwork, uploads, and private stem files.', 'Check FILESYSTEM_DISK configuration, directory permissions, and any mounted storage volume.'),
            'queue' => $this->probe('queue', 'Queue', function (): array {
                $pendingDefault = Queue::size('default');
                $pendingStems = Queue::size('stems');
                $failedJobs = DB::table(config('queue.failed.table', 'failed_jobs'))->count();
                $hasBacklog = $pendingDefault + $pendingStems > self::QUEUE_BACKLOG_WARNING_THRESHOLD;
                $hasFailures = $failedJobs > 0;

                return [
                    'status' => $hasFailures || $hasBacklog ? 'degraded' : 'healthy',
                    'message' => $hasFailures
                        ? 'Queue backend responds, but failed jobs need attention.'
                        : ($hasBacklog
                            ? 'Queue backend responds, but the backlog is elevated.'
                            : 'Queue backend responds.'),
                    'metrics' => [
                        'driver' => config('queue.default'),
                        'pendingDefault' => $pendingDefault,
                        'pendingStems' => $pendingStems,
                        'failedJobs' => $failedJobs,
                    ],
                    'actionUrl' => $hasFailures || $hasBacklog ? route('admin.queue.index') : null,
                    'actionLabel' => $hasFailures || $hasBacklog ? 'Review queued jobs' : null,
                    'fix' => $hasFailures
                        ? 'Inspect failed job messages, correct the underlying issue, then retry or discard failed jobs.'
                        : ($hasBacklog ? 'Confirm the matching queue workers are running and scale them if the backlog persists.' : null),
                ];
            }, 'Queue workers process AI, Spotify, and audio separation jobs.', 'Inspect failed jobs and pending work; start or scale the queue workers.'),
            'defaultWorker' => $this->heartbeat('default', 'Default queue worker'),
            'stemWorker' => $this->heartbeat('stem-worker', 'Stem worker'),
            'scheduler' => $this->heartbeat('scheduler', 'Scheduler'),
        ];

        $statuses = array_column($checks, 'status');
        $overallStatus = in_array('unavailable', $statuses, true)
            ? 'unavailable'
            : (in_array('degraded', $statuses, true) ? 'degraded' : 'healthy');

        return [
            'status' => $overallStatus,
            'checkedAt' => now()->toIso8601String(),
            'checks' => $checks,
            'summary' => [
                'healthy' => count(array_filter($statuses, fn (string $status): bool => $status === 'healthy')),
                'degraded' => count(array_filter($statuses, fn (string $status): bool => $status === 'degraded')),
                'unavailable' => count(array_filter($statuses, fn (string $status): bool => $status === 'unavailable')),
                'total' => count($statuses),
            ],
        ];
    }

    private function probe(
        string $component,
        string $label,
        callable $probe,
        string $impact,
        string $fix
    ): array {
        try {
            return array_merge([
                'label' => $label,
                'status' => 'healthy',
                'impact' => $impact,
                'fix' => null,
            ], $probe());
        } catch (Throwable $exception) {
            Log::warning('System health probe failed.', [
                'component' => $component,
                'exception' => $exception::class,
            ]);

            return [
                'label' => $label,
                'status' => 'unavailable',
                'message' => "{$label} probe failed.",
                'diagnostic' => $exception::class,
                'impact' => $impact,
                'fix' => $fix,
            ];
        }
    }

    private function heartbeat(string $component, string $label): array
    {
        try {
            $heartbeat = SystemHealthHeartbeat::query()->find($component);
        } catch (Throwable $exception) {
            Log::warning('System health heartbeat lookup failed.', [
                'component' => $component,
                'exception' => $exception::class,
            ]);

            return [
                'label' => $label,
                'status' => 'unavailable',
                'message' => 'The heartbeat could not be read from the database.',
                'diagnostic' => $exception::class,
                'impact' => $component === 'scheduler'
                    ? 'Scheduled cleanup and recurring maintenance may not run.'
                    : 'Background jobs for this queue may not be processed.',
                'fix' => 'Run php artisan migrate, then start the scheduler and the matching queue worker.',
                'actionUrl' => route('admin.queue.index'),
                'actionLabel' => 'Open queue operations',
            ];
        }

        $lastSeenAt = $heartbeat?->last_seen_at;
        $impact = $component === 'scheduler'
            ? 'Scheduled cleanup and recurring maintenance may not run.'
            : ($component === 'stem-worker'
                ? 'Audio stem separation jobs will remain queued.'
                : 'AI and Spotify background jobs may remain queued.');

        if (!$lastSeenAt || $lastSeenAt->isBefore(now()->subMinutes(self::HEARTBEAT_MAX_AGE_MINUTES))) {
            return [
                'label' => $label,
                'status' => 'degraded',
                'message' => 'No recent heartbeat received.',
                'lastSeen' => $lastSeenAt?->toIso8601String(),
                'impact' => $impact,
                'fix' => 'Start the scheduler and the matching worker; then wait up to one minute for a fresh heartbeat.',
                'actionUrl' => route('admin.queue.index'),
                'actionLabel' => 'Open queue operations',
            ];
        }

        return [
            'label' => $label,
            'status' => 'healthy',
            'message' => 'Heartbeat received.',
            'lastSeen' => $lastSeenAt->toIso8601String(),
            'impact' => $impact,
            'fix' => null,
        ];
    }
}
