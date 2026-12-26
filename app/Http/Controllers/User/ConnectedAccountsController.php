<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConnectedAccountsController extends Controller
{
    public function index(Request $request): Response
    {
        $connection = $request->user()->spotifyConnection;

        return Inertia::render('User/ConnectedAccounts', [
            'connection' => $connection ? [
                'spotify_user_id' => $connection->spotify_user_id,
                'display_name' => $connection->display_name,
                'image_url' => $connection->image_url,
                'country' => $connection->country,
                'product' => $connection->product,
                'connected_at' => $connection->connected_at,
                'revoked_at' => $connection->revoked_at,
                'scopes' => $connection->scopes
                    ? array_values(array_filter(explode(' ', $connection->scopes)))
                    : [],
            ] : null,
        ]);
    }
}
