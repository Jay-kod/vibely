<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpotifyAlbumAlias extends Model
{
    protected $fillable = [
        'user_id',
        'spotify_album_id',
        'album_name',
        'alias_name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
