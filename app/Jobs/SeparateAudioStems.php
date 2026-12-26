<?php

namespace App\Jobs;

use App\Models\StemSeparation;
use App\Services\StemSeparator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SeparateAudioStems implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 160;

    public function __construct(public string $separationId)
    {
    }

    public function handle(StemSeparator $separator): void
    {
        $separation = StemSeparation::find($this->separationId);
        if (!$separation) {
            return;
        }

        $disk = Storage::disk('local');
        $outputDirectory = 'stem-jobs/' . $separation->id . '/output';
        $absoluteOutputDirectory = $disk->path($outputDirectory);
        $separation->update(['status' => 'processing', 'error' => null]);

        try {
            $outputs = $separator->separate(
                $disk->path($separation->input_path),
                $absoluteOutputDirectory
            );
            $relativeOutputs = [];

            foreach ($outputs as $name => $absolutePath) {
                if (!in_array($name, ['vocals', 'bass', 'drums', 'other'], true) || !is_file($absolutePath)) {
                    continue;
                }

                $relative = substr($absolutePath, strlen($absoluteOutputDirectory));
                $relativeOutputs[$name] = $outputDirectory . '/' . ltrim(str_replace('\\', '/', $relative), '/');
            }

            if (!$relativeOutputs) {
                throw new \RuntimeException('No valid stem output files were produced.');
            }

            $separation->update([
                'status' => 'succeeded',
                'output_paths' => $relativeOutputs,
                'expires_at' => now()->addDay(),
            ]);
        } catch (Throwable $exception) {
            Log::error('Stem separation job failed.', [
                'stem_separation_id' => $separation->id,
                'user_id' => $separation->user_id,
                'exception' => $exception::class,
            ]);
            $separation->update([
                'status' => 'failed',
                'error' => 'Stem separation failed. Please try another audio file.',
                'output_paths' => null,
            ]);
            $disk->deleteDirectory($outputDirectory);
        } finally {
            $disk->delete($separation->input_path);
        }
    }

    public function failed(Throwable $exception): void
    {
        $separation = StemSeparation::find($this->separationId);
        if (!$separation) {
            return;
        }

        Log::error('Stem separation job exhausted its attempts.', [
            'stem_separation_id' => $separation->id,
            'user_id' => $separation->user_id,
            'exception' => $exception::class,
        ]);
        Storage::disk('local')->deleteDirectory('stem-jobs/' . $separation->id);
        $separation->update([
            'status' => 'failed',
            'error' => 'Stem separation failed. Please try another audio file.',
            'output_paths' => null,
        ]);
    }
}
