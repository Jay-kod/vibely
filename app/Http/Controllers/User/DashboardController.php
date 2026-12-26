<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\SavedSong;
use App\Models\SpotifyConnection;
use App\Services\EntitlementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, EntitlementService $entitlements): Response
    {
        $user = $request->user();
        
        $recentCards = Card::where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        $totalCards = Card::where('user_id', $user->id)->count();
        $entitlement = $entitlements->resolve($user);

        $savedMusicCount = SavedSong::where('user_id', $user->id)->count();
        $workspaceCount = $user->workspaces()->count();
        $spotifyConnected = SpotifyConnection::where('user_id', $user->id)->whereNull('revoked_at')->exists();

        return Inertia::render('Dashboard', [
            'recentCards' => $recentCards,
            'stats' => [
                'total_cards' => $totalCards,
                'daily_card_limit' => $entitlement['daily_card_limit'],
                'daily_card_count' => $entitlement['daily_card_count'],
                'cards_remaining_today' => $entitlement['cards_remaining_today'],
                'plan' => ucfirst($entitlement['plan']),
                'entitlement_source' => $entitlement['source'],
                'subscription_status' => $entitlement['subscription']['status'] ?? null,
                'in_grace_period' => (bool) ($entitlement['subscription']['in_grace_period'] ?? false),
                'saved_music' => $savedMusicCount,
                'workspaces' => $workspaceCount,
                'spotify_connected' => $spotifyConnected,
            ]
        ]);
    }
}
