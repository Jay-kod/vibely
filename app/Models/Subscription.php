<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Subscription extends Model
{
    use HasFactory;

    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAST_DUE = 'past_due';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_REVOKED = 'revoked';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'provider',
        'provider_customer_id',
        'provider_subscription_id',
        'status',
        'plan_code',
        'billing_interval',
        'currency',
        'amount_cents',
        'current_period_start',
        'current_period_end',
        'cancel_at_period_end',
        'canceled_at',
        'grace_period_ends_at',
        'ended_at',
        'revoked_at',
        'revoke_reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'canceled_at' => 'datetime',
            'grace_period_ends_at' => 'datetime',
            'ended_at' => 'datetime',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isInGracePeriod(?Carbon $at = null): bool
    {
        $now = $at ?? now();

        return $this->revoked_at === null
            && $this->status === self::STATUS_PAST_DUE
            && $this->grace_period_ends_at !== null
            && $this->grace_period_ends_at->isAfter($now);
    }

    public function grantsAccess(?Carbon $at = null): bool
    {
        $now = $at ?? now();

        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->status === self::STATUS_ACTIVE) {
            return $this->current_period_end === null || $this->current_period_end->isAfter($now);
        }

        if ($this->status === self::STATUS_PAST_DUE) {
            return $this->grace_period_ends_at !== null && $this->grace_period_ends_at->isAfter($now);
        }

        if ($this->status === self::STATUS_CANCELED) {
            return $this->current_period_end !== null && $this->current_period_end->isAfter($now);
        }

        return false;
    }
}
