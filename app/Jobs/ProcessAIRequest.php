<?php

namespace App\Jobs;

use App\Models\AiRequest;
use App\Services\MusicAIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessAIRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [5, 15];
    public int $timeout = 90;

    public function __construct(
        public string $requestId,
        public string $prompt,
        public string $feature,
        public ?int $workspaceId,
        public int $userId
    ) {
    }

    public function handle(MusicAIService $ai): void
    {
        $request = AiRequest::find($this->requestId);
        if (!$request) {
            return;
        }

        $request->update(['status' => 'processing']);

        try {
            $result = $ai->generate(
                $this->prompt,
                $this->feature,
                $this->workspaceId,
                $this->userId
            );

            if (isset($result['error']) && !empty($result['retryable']) && $this->job && $this->attempts() < $this->tries) {
                $request->update(['status' => 'queued', 'error' => null]);
                $this->release($this->backoff[$this->attempts() - 1] ?? 10);
                return;
            }

            $request->update([
                'status' => isset($result['error']) ? 'failed' : 'completed',
                'result' => $result,
                'error' => $result['error'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            if ($this->job && $this->attempts() < $this->tries) {
                $request->update(['status' => 'queued', 'error' => null]);
                throw $exception;
            }

            report($exception);
            $request->update([
                'status' => 'failed',
                'error' => 'The queued AI request failed unexpectedly.',
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        AiRequest::whereKey($this->requestId)->update([
            'status' => 'failed',
            'error' => 'The queued AI request could not be completed.',
        ]);
    }
}
