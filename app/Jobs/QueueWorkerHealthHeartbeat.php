<?php

namespace App\Jobs;

use App\Models\SystemHealthHeartbeat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class QueueWorkerHealthHeartbeat implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 10;

    public int $uniqueFor = 60;

    public function __construct(public string $component)
    {
    }

    public function uniqueId(): string
    {
        return $this->component;
    }

    public function handle(): void
    {
        SystemHealthHeartbeat::updateOrCreate(
            ['component' => $this->component],
            ['last_seen_at' => now()]
        );
    }
}
