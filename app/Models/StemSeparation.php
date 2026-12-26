<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StemSeparation extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'status',
        'input_path',
        'output_paths',
        'error',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'output_paths' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
