<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_DISPUTED = 'disputed';

    protected $fillable = [
        'user_id',
        'subscription_id',
        'provider',
        'provider_checkout_session_id',
        'provider_payment_intent_id',
        'provider_invoice_id',
        'provider_charge_id',
        'status',
        'quoted_amount_cents',
        'currency',
        'billing_interval',
        'paid_at',
        'refunded_at',
        'failure_reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'quoted_amount_cents' => 'integer',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
