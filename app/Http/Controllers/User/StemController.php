<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadStemAudioRequest;
use App\Jobs\SeparateAudioStems;
use App\Models\StemSeparation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class StemController extends Controller
{
    public function split(UploadStemAudioRequest $request): JsonResponse
    {
        $id = (string) Str::uuid();
        $directory = 'stem-jobs/' . $id . '/input';
        $inputPath = $request->file('audio')->store($directory, 'local');
        if (!$inputPath) {
            throw new \RuntimeException('Unable to store uploaded audio.');
        }

        $separation = StemSeparation::create([
            'id' => $id,
            'user_id' => $request->user()->id,
            'status' => 'queued',
            'input_path' => $inputPath,
            'expires_at' => now()->addDay(),
        ]);

        try {
            SeparateAudioStems::dispatch($separation->id)->onQueue('stems');
        } catch (\Throwable $exception) {
            Storage::disk('local')->deleteDirectory('stem-jobs/' . $separation->id);
            $separation->delete();
            throw $exception;
        }

        return response()->json([
            'job_id' => $separation->id,
            'status' => $separation->status,
            'status_url' => route('user.stems.status', $separation),
        ], 202);
    }

    public function status(Request $request, StemSeparation $separation): JsonResponse
    {
        abort_unless($separation->user_id === $request->user()->id, 404);

        $stems = [];
        if ($separation->status === 'succeeded' && $separation->expires_at->isFuture()) {
            foreach ($separation->output_paths ?? [] as $name => $path) {
                if (Storage::disk('local')->exists($path)) {
                    $stems[$name] = URL::temporarySignedRoute(
                        'user.stems.download',
                        now()->addMinutes(15),
                        ['stemSeparation' => $separation->id, 'stemName' => $name]
                    );
                }
            }
        }

        return response()->json([
            'job_id' => $separation->id,
            'status' => $separation->status,
            'stems' => $stems,
            'error' => $separation->error,
        ]);
    }

    public function download(StemSeparation $stemSeparation, string $stemName)
    {
        abort_unless(in_array($stemName, ['vocals', 'bass', 'drums', 'other'], true), 404);
        abort_if($stemSeparation->expires_at->isPast(), 404);

        $path = $stemSeparation->output_paths[$stemName] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $stemName . '.wav', [
            'Content-Type' => 'audio/wav',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
