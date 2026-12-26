<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Card extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'song_title',
        'artist',
        'album',
        'album_art_url',
        'album_art_path',
        'release_year',
        'genre',
        'duration',
        'record_label',
        'bpm',
        'bpm_estimated',
        'musical_key',
        'key_estimated',
        'stream_count',
        'listener_count',
        'chart_position',
        'platform',
        'theme',
        'caption',
        'caption_is_ai',
        'stats_visible',
        'accent_color',
        'thumbnail_path',
    ];

    protected function casts(): array
    {
        return [
            'bpm_estimated' => 'boolean',
            'key_estimated' => 'boolean',
            'stats_visible' => 'boolean',
            'caption_is_ai' => 'boolean',
            'stream_count' => 'integer',
            'listener_count' => 'integer',
            'release_year' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAlbumArtUrlAttribute(?string $value): ?string
    {
        $path = $this->attributes['album_art_path'] ?? null;

        return $path ? Storage::disk('public')->url($path) : $value;
    }
}
