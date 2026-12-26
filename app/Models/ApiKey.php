<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'service',
        'client_id',
        'client_secret',
        'api_key',
        'status',
        'last_tested_at',
        'last_test_message',
        'daily_calls',
        'daily_calls_reset_date',
    ];

    protected $hidden = [
        'client_id',
        'client_secret',
        'api_key',
    ];

    protected function casts(): array
    {
        return [
            'client_id' => 'encrypted',
            'client_secret' => 'encrypted',
            'api_key' => 'encrypted',
            'last_tested_at' => 'datetime',
            'daily_calls_reset_date' => 'date',
        ];
    }
}
