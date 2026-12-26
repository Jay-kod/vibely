<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpotifyConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpotifyConnectionAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $query = SpotifyConnection::query()
            ->with('user:id,name,email,role')
            ->select([
                'id',
                'user_id',
                'spotify_user_id',
                'display_name',
                'country',
                'product',
                'image_url',
                'connected_at',
                'expires_at',
                'revoked_at',
            ]);

        if ($search !== '') {
            $query->where(function ($connectionQuery) use ($search): void {
                $connectionQuery
                    ->where('display_name', 'like', "%{$search}%")
                    ->orWhere('spotify_user_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $connections = $query
            ->orderByDesc('connected_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (SpotifyConnection $connection) => [
                'id' => $connection->id,
                'spotify_user_id' => $connection->spotify_user_id,
                'display_name' => $connection->display_name,
                'country' => $connection->country,
                'product' => $connection->product,
                'image_url' => $connection->image_url,
                'connected_at' => $connection->connected_at,
                'expires_at' => $connection->expires_at,
                'revoked_at' => $connection->revoked_at,
                'user' => $connection->user ? [
                    'id' => $connection->user->id,
                    'name' => $connection->user->name,
                    'email' => $connection->user->email,
                    'role' => $connection->user->role,
                ] : null,
            ]);

        return Inertia::render('Admin/SpotifyAccounts', [
            'connections' => $connections,
            'filters' => ['search' => $search],
            'stats' => [
                'total' => SpotifyConnection::count(),
                'connected' => SpotifyConnection::whereNull('revoked_at')->count(),
                'disconnected' => SpotifyConnection::whereNotNull('revoked_at')->count(),
            ],
        ]);
    }

    public function disconnect(Request $request, SpotifyConnection $spotifyConnection): RedirectResponse
    {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        if ($spotifyConnection->revoked_at) {
            return redirect()->back()->with('error', 'This Spotify account is already disconnected.');
        }

        $userName = $spotifyConnection->user?->name ?? 'the user';
        $spotifyConnection->disconnect();

        return redirect()->back()->with('success', "Spotify account for {$userName} disconnected.");
    }

    public function destroy(Request $request, SpotifyConnection $spotifyConnection): RedirectResponse
    {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $userName = $spotifyConnection->user?->name ?? 'the user';
        $spotifyConnection->delete();

        return redirect()->back()->with(
            'success',
            "Spotify connection for {$userName} permanently deleted."
        );
    }
}
