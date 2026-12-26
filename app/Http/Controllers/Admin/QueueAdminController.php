<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAIRequest;
use App\Jobs\ProcessSpotifyRequest;
use App\Models\AiRequest;
use App\Models\SpotifyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QueueAdminController extends Controller
{
    public function index(): Response
    {
        $aiRequests = AiRequest::query()
            ->with(['user:id,name,email'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (AiRequest $request) => [
                'id' => $request->id,
                'type' => 'AI',
                'operation' => $request->feature,
                'status' => $request->status,
                'error' => $request->error,
                'user' => $request->user?->name,
                'created_at' => $request->created_at,
            ]);

        $spotifyRequests = SpotifyRequest::query()
            ->with(['user:id,name,email'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (SpotifyRequest $request) => [
                'id' => $request->id,
                'type' => 'Spotify',
                'operation' => $request->operation,
                'status' => $request->status,
                'error' => $request->error,
                'user' => $request->user?->name,
                'created_at' => $request->created_at,
            ]);

        $operations = $aiRequests
            ->concat($spotifyRequests)
            ->sortByDesc('created_at')
            ->values();

        return Inertia::render('Admin/QueueOperations', [
            'operations' => $operations,
            'stats' => [
                'ai_failed' => AiRequest::where('status', 'failed')->count(),
                'ai_processing' => AiRequest::whereIn('status', ['queued', 'processing'])->count(),
                'spotify_failed' => SpotifyRequest::where('status', 'failed')->count(),
                'spotify_processing' => SpotifyRequest::whereIn('status', ['queued', 'processing'])->count(),
            ],
        ]);
    }

    public function retry(Request $request, string $type, string $operationId): RedirectResponse
    {
        if ($type === 'ai') {
            $operation = AiRequest::find($operationId);
            if (!$operation) {
                return redirect()->back()->with('error', 'Queued AI operation not found.');
            }

            $prompt = $operation->result['prompt'] ?? null;
            if (!$prompt) {
                $prompt = 'Retry the previously queued AI operation.';
            }

            $operation->update([
                'status' => 'queued',
                'error' => null,
            ]);
            ProcessAIRequest::dispatch(
                $operation->id,
                $prompt,
                $operation->feature,
                $operation->workspace_id,
                $operation->user_id
            );

            return redirect()->back()->with('success', 'AI operation queued for retry.');
        }

        if ($type === 'spotify') {
            $operation = SpotifyRequest::find($operationId);
            if (!$operation) {
                return redirect()->back()->with('error', 'Queued Spotify operation not found.');
            }

            $operation->update([
                'status' => 'queued',
                'error' => null,
            ]);
            ProcessSpotifyRequest::dispatch($operation->id);

            return redirect()->back()->with('success', 'Spotify operation queued for retry.');
        }

        return redirect()->back()->with('error', 'Unknown queued operation type.');
    }
}
