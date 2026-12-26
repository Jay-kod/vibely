<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SpotifyConnection extends Model
{
    protected $fillable = [
        'user_id', 'spotify_user_id', 'display_name', 'country', 'product',
        'image_url', 'access_token', 'refresh_token', 'scopes', 'expires_at',
        'connected_at', 'revoked_at',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function disconnect(): void
    {
        $revokedAt = now();

        DB::transaction(function () use ($revokedAt): void {
            foreach ($this->user->workspaces as $workspace) {
                $workspace->spotifyConnections()->updateExistingPivot($this->id, [
                    'revoked_at' => $revokedAt,
                ]);
            }

            $this->forceFill([
                'revoked_at' => $revokedAt,
                'access_token' => '',
                'refresh_token' => '',
                'expires_at' => $revokedAt,
            ])->save();
        });
    }
}
