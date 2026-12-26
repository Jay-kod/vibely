<?php

namespace App\Models;

use App\Notifications\EmailVerificationOtp;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'profile_photo',
        'is_suspended',
        'daily_card_count',
        'daily_card_reset_date',
        'plan',
        'google_id',
        'stripe_customer_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verification_code_hash',
        'email_verification_code_expires_at',
        'email_verification_code_sent_at',
        'email_verification_code_attempts',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_code_expires_at' => 'datetime',
            'email_verification_code_sent_at' => 'datetime',
            'email_verification_code_attempts' => 'integer',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
            'daily_card_reset_date' => 'date',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        if ($this->hasVerifiedEmail()) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresIn = (int) config('auth.verification.otp_expire', 10);

        $this->forceFill([
            'email_verification_code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'email_verification_code_expires_at' => now()->addMinutes($expiresIn),
            'email_verification_code_sent_at' => now(),
            'email_verification_code_attempts' => 0,
        ])->save();

        $this->notify(new EmailVerificationOtp($code, $expiresIn));
    }

    public function verificationCodeResendAvailableIn(): int
    {
        if (! $this->email_verification_code_sent_at) {
            return 0;
        }

        $availableAt = $this->email_verification_code_sent_at
            ->copy()
            ->addSeconds((int) config('auth.verification.otp_resend_cooldown', 30));

        return max(0, $availableAt->getTimestamp() - now()->getTimestamp());
    }

    // ─── Role Helpers ────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function isPremium(): bool
    {
        return app(\App\Services\EntitlementService::class)->hasActivePremium($this);
    }

    // ─── Relationships ───────────────────────────────────────

    public function premiumGrants(): HasMany
    {
        return $this->hasMany(PremiumGrant::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function savedSongs(): HasMany
    {
        return $this->hasMany(SavedSong::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function searchLogs(): HasMany
    {
        return $this->hasMany(SearchLog::class);
    }

    public function ownedWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function workspaceMemberships(): HasMany
    {
        return $this->hasMany(WorkspaceMembership::class);
    }

    public function workspaces()
    {
        return $this->belongsToMany(Workspace::class, 'workspace_memberships')
            ->withPivot(['role', 'permissions', 'joined_at'])
            ->withTimestamps();
    }

    public function spotifyConnection()
    {
        return $this->hasOne(SpotifyConnection::class);
    }
}
