<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\SpotifyConnection;
use App\Models\SpotifyOperationLog;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use App\Services\SpotifyAccountService;
use Inertia\Inertia;
use Inertia\Response;

class SpotifyAdminController extends Controller
{
    public function index(SpotifyAccountService $spotify): Response
    {
        $credentials = ApiKey::where('service', 'spotify')->first();
        $configured = (bool) (
            ($credentials && $credentials->client_id && $credentials->client_secret)
            || (config('services.spotify.client_id') && config('services.spotify.client_secret'))
        );
        $source = $credentials && $credentials->client_id && $credentials->client_secret
            ? 'database'
            : ($configured ? 'environment' : 'not configured');

        return Inertia::render('Admin/Spotify', [
            'integration' => [
                'configured' => $configured,
                'source' => $source,
                'status' => $credentials?->status ?? 'untested',
                'last_tested_at' => $credentials?->last_tested_at,
                'redirect_uri' => $spotify->redirectUri(),
                'callback_route' => route('user.spotify.callback'),
                'scopes' => $spotify->scopes(),
                'oauth_ready' => $configured,
            ],
            'account_count' => SpotifyConnection::whereNull('revoked_at')->count(),
            'workspace_share_count' => DB::table('workspace_spotify_connections')->whereNull('revoked_at')->count(),
            'workspace_count' => Workspace::count(),
            'recent_operations' => SpotifyOperationLog::query()
                ->latest()
                ->limit(20)
                ->get(['operation', 'spotify_resource_id', 'status', 'created_at'])
                ->map(fn ($log) => [
                    'operation' => $log->operation,
                    'resource' => $log->spotify_resource_id ? 'Spotify resource' : null,
                    'status' => $log->status,
                    'created_at' => $log->created_at,
                ]),
        ]);
    }
}
