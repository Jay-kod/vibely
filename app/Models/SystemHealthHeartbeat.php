<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemHealthHeartbeat extends Model
{
    protected $primaryKey = 'component';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['component', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }
}
