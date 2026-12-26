<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\MusicAIService;
use App\Models\Workspace;
use App\Models\AiRequest;
use App\Jobs\ProcessAIRequest;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AIController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('User/AIAssistant', [
            'workspaces' => $request->user()->workspaces()->get(['workspaces.id', 'workspaces.name']),
        ]);
    }

    public function generate(Request $request, MusicAIService $ai): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'feature' => ['nullable', 'string', 'max:50'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
        ]);

        $workspaceId = $validated['workspace_id'] ?? null;
        if ($workspaceId) {
            $workspace = Workspace::findOrFail($workspaceId);
            $this->authorize('useAI', $workspace);
        }

        $prompt = "You are Vibely's music operations assistant. Provide practical, accurate music suggestions. "
            . "Never claim to have measured BPM or audio features; label estimates clearly. "
            . "If proposing Spotify modifications, present a preview and explicitly require approval. "
            . "User request:\n" . $validated['message'];

        $result = $ai->generate(
            $prompt,
            $validated['feature'] ?? 'assistant',
            $workspaceId,
            $request->user()->id
        );

        return response()->json($result);
    }

    public function playlistProposal(Request $request, MusicAIService $ai): JsonResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'max:200'],
            'mood' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:100'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
        ]);

        $workspaceId = $validated['workspace_id'] ?? null;
        if ($workspaceId) {
            $workspace = Workspace::findOrFail($workspaceId);
            $this->authorize('useAI', $workspace);
        }

        $prompt = "Create a playlist naming and description proposal for the following music brief. "
            . "Theme: {$validated['theme']}. "
            . "Mood: " . ($validated['mood'] ?: 'not specified') . ". "
            . "Genre: " . ($validated['genre'] ?: 'not specified') . ". "
            . "Respond only with valid JSON using this exact shape: "
            . '{"name":"short distinctive name","description":"engaging description under 300 characters","public":false,"reason":"brief explanation"}. '
            . "Do not claim that audio tracks or BPM values were measured.";

        $result = $ai->generate(
            $prompt,
            'playlist_proposal',
            $workspaceId,
            $request->user()->id
        );

        $proposal = null;
        if (!empty($result['text'])) {
            $json = trim($result['text']);
            if (str_starts_with($json, '```')) {
                $json = preg_replace('/^```(?:json)?\s*/i', '', $json);
                $json = preg_replace('/\s*```$/', '', $json);
            }
            $decoded = json_decode((string) $json, true);
            if (is_array($decoded)) {
                $proposal = [
                    'name' => mb_substr((string) ($decoded['name'] ?? ''), 0, 100),
                    'description' => mb_substr((string) ($decoded['description'] ?? ''), 0, 300),
                    'public' => (bool) ($decoded['public'] ?? false),
                    'reason' => mb_substr((string) ($decoded['reason'] ?? ''), 0, 500),
                ];
            }
        }

        if (!$proposal || !$proposal['name']) {
            return response()->json([
                'provider' => $result['provider'] ?? null,
                'proposal' => null,
                'error' => $result['error'] ?? 'The AI provider did not return a valid playlist proposal.',
            ], 502);
        }

        return response()->json([
            'provider' => $result['provider'],
            'model' => $result['model'] ?? null,
            'proposal' => $proposal,
        ]);
    }

    public function moodGenreProposal(Request $request, MusicAIService $ai): JsonResponse
    {
        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:300'],
            'mood' => ['required', 'string', 'max:100'],
            'genre' => ['required', 'string', 'max:100'],
            'track_count' => ['required', 'integer', 'min:3', 'max:30'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
        ]);

        $workspaceId = $validated['workspace_id'] ?? null;
        if ($workspaceId) {
            $workspace = Workspace::findOrFail($workspaceId);
            $this->authorize('useAI', $workspace);
        }

        $prompt = "Plan a mood and genre-based playlist for Vibely. "
            . "Goal: {$validated['goal']}. Mood: {$validated['mood']}. Genre: {$validated['genre']}. "
            . "Target track count: {$validated['track_count']}. "
            . "Respond only with valid JSON using this exact shape: "
            . '{"name":"playlist name","description":"playlist description","sequence":["opening","building","peak","closing"],'
            . '"tracks":[{"title":"known song title","artist":"artist name","reason":"why it fits"}],'
            . '"organisation":"brief organisation guidance"}. '
            . "Only suggest real, widely identifiable tracks. Do not claim to have measured BPM or key. "
            . "Do not include Spotify IDs or claim that tracks are currently available.";

        $result = $ai->generate(
            $prompt,
            'mood_genre_playlist',
            $workspaceId,
            $request->user()->id
        );

        $proposal = null;
        if (!empty($result['text'])) {
            $json = trim($result['text']);
            if (str_starts_with($json, '```')) {
                $json = preg_replace('/^```(?:json)?\s*/i', '', $json);
                $json = preg_replace('/\s*```$/', '', $json);
            }
            $decoded = json_decode((string) $json, true);

            if (is_array($decoded)) {
                $tracks = [];
                foreach (($decoded['tracks'] ?? []) as $track) {
                    if (!is_array($track)) {
                        continue;
                    }
                    $title = trim((string) ($track['title'] ?? ''));
                    $artist = trim((string) ($track['artist'] ?? ''));
                    if (!$title || !$artist) {
                        continue;
                    }
                    $tracks[] = [
                        'title' => mb_substr($title, 0, 255),
                        'artist' => mb_substr($artist, 0, 255),
                        'reason' => mb_substr((string) ($track['reason'] ?? ''), 0, 500),
                    ];
                }

                $proposal = [
                    'name' => mb_substr((string) ($decoded['name'] ?? ''), 0, 100),
                    'description' => mb_substr((string) ($decoded['description'] ?? ''), 0, 300),
                    'sequence' => array_values(array_map(
                        fn ($item) => mb_substr((string) $item, 0, 100),
                        is_array($decoded['sequence'] ?? null) ? $decoded['sequence'] : []
                    )),
                    'tracks' => array_slice($tracks, 0, (int) $validated['track_count']),
                    'organisation' => mb_substr((string) ($decoded['organisation'] ?? ''), 0, 500),
                ];
            }
        }

        if (!$proposal || !$proposal['name']) {
            return response()->json([
                'provider' => $result['provider'] ?? null,
                'proposal' => null,
                'error' => $result['error'] ?? 'The AI provider did not return a valid mood and genre proposal.',
            ], 502);
        }

        return response()->json([
            'provider' => $result['provider'],
            'model' => $result['model'] ?? null,
            'proposal' => $proposal,
        ]);
    }

    public function queue(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:4000'],
            'feature' => ['nullable', 'string', 'max:50'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
        ]);

        $workspaceId = $validated['workspace_id'] ?? null;
        if ($workspaceId) {
            $workspace = Workspace::findOrFail($workspaceId);
            $this->authorize('useAI', $workspace);
        }

        $requestId = (string) Str::uuid();
        AiRequest::create([
            'id' => $requestId,
            'user_id' => $request->user()->id,
            'workspace_id' => $workspaceId,
            'feature' => $validated['feature'] ?? 'assistant',
            'status' => 'queued',
        ]);

        ProcessAIRequest::dispatch(
            $requestId,
            $validated['prompt'],
            $validated['feature'] ?? 'assistant',
            $workspaceId,
            $request->user()->id
        );

        return response()->json([
            'request_id' => $requestId,
            'status' => 'queued',
        ], 202);
    }

    public function status(Request $request, string $aiRequest): JsonResponse
    {
        $queuedRequest = AiRequest::whereKey($aiRequest)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$queuedRequest) {
            return response()->json([
                'error' => 'Queued AI request not found.',
            ], 404);
        }

        return response()->json([
            'request_id' => $queuedRequest->id,
            'status' => $queuedRequest->status,
            'result' => $queuedRequest->result,
            'error' => $queuedRequest->error,
        ]);
    }
}
