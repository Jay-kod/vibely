<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpotifyOperationLog extends Model
{
    protected $fillable = ['user_id', 'workspace_id', 'operation', 'spotify_resource_id', 'status', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
