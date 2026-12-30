<?php

declare(strict_types=1);

namespace App\Core\Models;

use App\Core\Support\HouseholdScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $name
 * @property string $timezone
 * @property int $finance_period_start_day
 * @property bool $finance_integration_enabled
 * @property \Carbon\CarbonImmutable|null $onboarded_at
 * @property string|null $telegram_group_chat_id
 * @property string|null $telegram_group_title
 * @property string $telegram_digest_target
 * @property string|null $group_digest_time
 * @property \Carbon\CarbonImmutable|null $last_group_digest_sent_on
 * @property string|null $calendar_feed_token
 */
class Household extends Model
{
    use HasUlids;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'timezone',
        'finance_period_start_day',
        'finance_integration_enabled',
        'onboarded_at',
        'telegram_group_chat_id',
        'telegram_group_title',
        'telegram_digest_target',
        'group_digest_time',
        'last_group_digest_sent_on',
        'calendar_feed_token',
    ];

    protected $hidden = [
        'calendar_feed_token',
    ];

    protected $attributes = [
        'timezone' => 'Asia/Jakarta',
        'finance_period_start_day' => 1,
        'finance_integration_enabled' => true,
        'telegram_digest_target' => 'dm',
    ];

    protected function casts(): array
    {
        return [
            'finance_period_start_day' => 'integer',
            'finance_integration_enabled' => 'boolean',
            'onboarded_at' => 'immutable_datetime',
            'last_group_digest_sent_on' => 'immutable_date',
        ];
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null;
    }

    /** @return HasMany<HouseholdMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(HouseholdMember::class);
    }

    /** @return HasMany<HouseholdFinancePeriodSetting, $this> */
    public function financePeriodSettings(): HasMany
    {
        return $this->hasMany(HouseholdFinancePeriodSetting::class)->orderBy('effective_on');
    }

    public function activeFinancePeriod(): ?HouseholdFinancePeriodSetting
    {
        $today = CarbonImmutable::now($this->timezone)->toDateString();
        $settings = $this->relationLoaded('financePeriodSettings')
            ? $this->financePeriodSettings->sortByDesc('effective_on')
            : $this->financePeriodSettings()
                ->withoutGlobalScope(HouseholdScope::class)
                ->reorder('effective_on', 'desc')
                ->get();

        foreach ($settings as $setting) {
            if ($setting->ends_on !== null
                && $setting->effective_on->toDateString() <= $today
                && $setting->ends_on->toDateString() >= $today) {
                return $setting;
            }
        }

        return null;
    }

    public function latestExpiredFinancePeriod(): ?HouseholdFinancePeriodSetting
    {
        $today = CarbonImmutable::now($this->timezone)->toDateString();

        return $this->financePeriodSettings()
            ->withoutGlobalScope(HouseholdScope::class)
            ->reorder('ends_on', 'desc')
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '<', $today)
            ->first();
    }

    public function hasActiveFinancePeriod(): bool
    {
        $today = CarbonImmutable::now($this->timezone)->toDateString();
        $settings = $this->relationLoaded('financePeriodSettings')
            ? $this->financePeriodSettings->sortByDesc('effective_on')
            : $this->financePeriodSettings()
                ->withoutGlobalScope(HouseholdScope::class)
                ->reorder('effective_on', 'desc')
                ->get();

        if ($settings->isEmpty()) {
            return false;
        }

        if ($settings->every(static fn (HouseholdFinancePeriodSetting $setting): bool => $setting->ends_on === null)) {
            return true;
        }

        foreach ($settings as $setting) {
            if ($setting->ends_on === null && $setting->effective_on->toDateString() <= $today) {
                return true;
            }
            if ($setting->ends_on !== null
                && $setting->effective_on->toDateString() <= $today
                && $setting->ends_on->toDateString() >= $today) {
                return true;
            }
        }

        return false;
    }

    /** @return HasMany<HouseholdInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(HouseholdInvitation::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\Account, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\Account::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\Category::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\Transaction::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\Budget, $this> */
    public function budgets(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\Budget::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\AllocationPlan, $this> */
    public function allocationPlans(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\AllocationPlan::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\RecurringBill, $this> */
    public function recurringBills(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\RecurringBill::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\Loan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\Loan::class);
    }

    /** @return HasMany<\App\Modules\Finance\Models\PlannedItem, $this> */
    public function plannedItems(): HasMany
    {
        return $this->hasMany(\App\Modules\Finance\Models\PlannedItem::class);
    }
}
