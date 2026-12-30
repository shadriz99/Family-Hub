<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Core\Models\HouseholdMember;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

/**
 * @property \Illuminate\Support\Carbon|null $disabled_at
 * @property \Illuminate\Support\Carbon|null $last_daily_digest_sent_on
 * @property \Illuminate\Support\Carbon|null $two_factor_otp_expires_at
 * @property list<string>|null $two_factor_recovery_codes
 * @property string|null $two_factor_totp_secret
 * @property \Illuminate\Support\Carbon|null $two_factor_totp_confirmed_at
 * @property string $two_factor_method
 * @property int $two_factor_attempts
 * @property bool $two_factor_email_enabled
 * @property bool $notify_push
 * @property bool $notify_email
 * @property bool $notify_telegram
 * @property bool $is_system_admin
 */
#[Fillable([
    'name',
    'email',
    'password',
    'locale',
    'notify_push',
    'notify_email',
    'notify_telegram',
    'quiet_hours_start',
    'quiet_hours_end',
    'daily_digest_time',
    'last_daily_digest_sent_on',
    'disabled_at',
    'two_factor_email_enabled',
    'two_factor_otp_code',
    'two_factor_otp_expires_at',
    'two_factor_attempts',
    'two_factor_recovery_codes',
    'two_factor_totp_secret',
    'two_factor_totp_confirmed_at',
    'two_factor_method',
])]
#[Hidden(['password', 'remember_token', 'two_factor_otp_code', 'two_factor_recovery_codes', 'two_factor_totp_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasPushSubscriptions;
    use HasUlids;
    use Notifiable;

    /** @return HasOne<HouseholdMember, $this> */
    public function householdMembership(): HasOne
    {
        return $this->hasOne(HouseholdMember::class);
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return (bool) $this->two_factor_email_enabled
            || ($this->two_factor_totp_secret !== null && $this->two_factor_totp_confirmed_at !== null);
    }

    public function hasTotpConfigured(): bool
    {
        return $this->two_factor_totp_secret !== null && $this->two_factor_totp_confirmed_at !== null;
    }

    public function activeTwoFactorMethod(): string
    {
        if ($this->two_factor_method === 'totp' && $this->hasTotpConfigured()) {
            return 'totp';
        }

        return 'email';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_system_admin' => 'boolean',
            'disabled_at' => 'datetime',
            'notify_push' => 'boolean',
            'notify_email' => 'boolean',
            'notify_telegram' => 'boolean',
            'last_daily_digest_sent_on' => 'date',
            'two_factor_email_enabled' => 'boolean',
            'two_factor_otp_expires_at' => 'datetime',
            'two_factor_attempts' => 'integer',
            'two_factor_recovery_codes' => 'array',
            'two_factor_totp_secret' => 'encrypted',
            'two_factor_totp_confirmed_at' => 'datetime',
        ];
    }
}
