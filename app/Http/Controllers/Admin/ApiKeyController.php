<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    public function index(): Response
    {
        $apiKeys = ApiKey::all();

        // Ensure all expected services exist in DB
        $services = ['spotify', 'lastfm', 'itunes', 'deezer', 'musicbrainz', 'lrclib', 'openai'];
        foreach ($services as $service) {
            if (!$apiKeys->where('service', $service)->first()) {
                ApiKey::create(['service' => $service]);
                $apiKeys = ApiKey::all();
            }
        }

        return Inertia::render('Admin/ApiKeys', [
            'apiKeys' => $apiKeys->map(function ($key) {
                return [
                    'id' => $key->id,
                    'service' => $key->service,
                    'has_client_id' => !empty($key->client_id),
                    'has_client_secret' => !empty($key->client_secret),
                    'has_api_key' => !empty($key->api_key),
                    'status' => $key->status,
                    'last_tested_at' => $key->last_tested_at,
                    'daily_calls' => $key->daily_calls,
                ];
            }),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service' => 'required|string|in:spotify,lastfm,itunes,deezer,musicbrainz,lrclib,openai',
            'client_id' => 'nullable|string',
            'client_secret' => 'nullable|string',
            'api_key' => 'nullable|string',
        ]);

        ApiKey::updateOrCreate(
            ['service' => $validated['service']],
            array_filter([
                'client_id' => $validated['client_id'] ?? null,
                'client_secret' => $validated['client_secret'] ?? null,
                'api_key' => $validated['api_key'] ?? null,
                'status' => 'untested',
            ])
        );

        return redirect()->back()->with('success', 'API key saved successfully.');
    }

    public function update(Request $request, ApiKey $apiKey): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => 'nullable|string',
            'client_secret' => 'nullable|string',
            'api_key' => 'nullable|string',
        ]);

        $apiKey->update(array_filter([
            'client_id' => $validated['client_id'] ?? null,
            'client_secret' => $validated['client_secret'] ?? null,
            'api_key' => $validated['api_key'] ?? null,
            'status' => 'untested',
        ]));

        return redirect()->back()->with('success', 'API key updated.');
    }

    /**
     * Test an API connection
     */
    public function test(ApiKey $apiKey): JsonResponse
    {
        $status = 'error';
        $message = 'Connection test failed.';

        try {
            switch ($apiKey->service) {
                case 'lastfm':
                    $response = Http::timeout(15)->get('https://ws.audioscrobbler.com/2.0/', [
                        'method' => 'chart.getTopTracks',
                        'api_key' => $apiKey->api_key,
                        'format' => 'json',
                        'limit' => 1,
                    ]);
                    if ($response->successful() && !isset($response->json()['error'])) {
                        $status = 'connected';
                        $message = 'Last.fm API is connected and working.';
                    }
                    break;

                case 'spotify':
                    $response = Http::timeout(5)->asForm()->post('https://accounts.spotify.com/api/token', [
                        'grant_type' => 'client_credentials',
                        'client_id' => $apiKey->client_id,
                        'client_secret' => $apiKey->client_secret,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'Spotify API is connected and working.';
                    }
                    break;

                case 'itunes':
                    $response = Http::timeout(5)->get('https://itunes.apple.com/search', [
                        'term' => 'test',
                        'limit' => 1,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'iTunes API is connected and working.';
                    }
                    break;

                case 'deezer':
                    $response = Http::timeout(5)->get('https://api.deezer.com/search', [
                        'q' => 'test',
                        'limit' => 1,
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'Deezer API is connected and working.';
                    }
                    break;

                case 'musicbrainz':
                    $response = Http::withHeaders([
                        'User-Agent' => 'Songcard/1.0 ( support@songcard.test )',
                        'Accept' => 'application/json',
                    ])->timeout(5)->get('https://musicbrainz.org/ws/2/recording/', [
                        'query' => 'test',
                        'limit' => 1,
                        'fmt' => 'json'
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'MusicBrainz API is connected and working.';
                    }
                    break;

                case 'lrclib':
                    $response = Http::withHeaders([
                        'User-Agent' => 'Songcard/1.0',
                    ])->timeout(5)->get('https://lrclib.net/api/search', [
                        'q' => 'test',
                    ]);
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'LRCLIB API is connected and working.';
                    }
                    break;

                case 'openai':
                    // Test by listing available models — lightweight and confirms the key works
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $apiKey->api_key,
                    ])->timeout(10)->get('https://api.openai.com/v1/models');
                    if ($response->successful()) {
                        $status = 'connected';
                        $message = 'OpenAI API is connected and working.';
                    } else {
                        $message = 'OpenAI API key is invalid or expired.';
                    }
                    break;
            }
        } catch (\Exception $e) {
            $message = 'Connection test failed: ' . $e->getMessage();
        }

        $apiKey->update([
            'status' => $status,
            'last_tested_at' => now(),
        ]);

        return response()->json([
            'status' => $status,
            'message' => $message,
        ]);
    }
}
