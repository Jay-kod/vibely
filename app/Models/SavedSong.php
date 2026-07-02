<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSong extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'song_title',
        'artist',
        'album',
        'album_art_url',
        'spotify_id',
        'lastfm_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
