<?php

declare(strict_types=1);

namespace App\Core\Services;

use App\Core\Alerts\AlertAggregator;
use App\Core\Models\Household;
use App\Core\Notifications\DailyDigestNotification;
use App\Core\Support\HouseholdContext;
use App\Core\Support\PeriodResolver;
use App\Models\User;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\BudgetService;
use App\Modules\Finance\Services\TelegramBotService;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Task;
use Carbon\CarbonImmutable;

final class DailyDigestService
{
    public function __construct(
        private readonly HouseholdContext $context,
        private readonly AlertAggregator $alertAggregator,
        private readonly QuietHoursCalculator $quietHoursCalculator,
        private readonly BudgetService $budgetService,
        private readonly TelegramBotService $telegramBot,
    ) {
    }

    /**
     * Attempts to send a daily digest to a user within their household context.
     * Returns true if sent, false if skipped/suppressed/already sent.
     */
    public function sendToUser(Household $household, User $user, ?CarbonImmutable $now = null, bool $force = false): bool
    {
        $timezone = $household->timezone ?: 'Asia/Jakarta';
        $now = $now ?? CarbonImmutable::now('UTC');
        $localNow = $now->setTimezone($timezone);
        $todayDateString = $localNow->toDateString();

        // 1. Idempotency check: Already sent for today in household timezone? (ignored if forced)
        if (! $force && $user->last_daily_digest_sent_on?->toDateString() === $todayDateString) {
            return false;
        }

        // 2. Quiet hours check: Is user currently in quiet hours? (ignored if forced)
        if (! $force && $this->isInQuietHours($user, $now, $timezone)) {
            return false;
        }

        // 3. Build digest content under household tenant context
        return $this->context->runInContext($household, function () use ($household, $user, $localNow, $todayDateString, $force): bool {
            $digestData = $this->gatherDigestData($household, $localNow);

            // 4. Dispatch notification (database, push, mail, and Telegram DM if routed)
            // Always send scheduled morning greeting even when all sections are empty.
            $user->notify(new DailyDigestNotification($household, $digestData));

            // 5. Send shared digest to linked family Telegram group once/day if configured ('group' or 'both')
            $this->sendToGroupIfConfigured($household, $digestData, $localNow, $force);

            // 6. Record last sent date
            $user->last_daily_digest_sent_on = \Illuminate\Support\Carbon::parse($todayDateString);
            $user->save();

            return true;
        });
    }

    /**
     * Dispatches the shared household morning digest to the linked family Telegram group
     * independently of individual member quiet hours.
     */
    public function sendToHouseholdGroup(Household $household, ?CarbonImmutable $now = null, bool $force = false): bool
    {
        $target = $household->telegram_digest_target ?: 'dm';
        if (! in_array($target, ['group', 'both'], true) || empty($household->telegram_group_chat_id)) {
            return false;
        }

        $timezone = $household->timezone ?: 'Asia/Jakarta';
        $nowUtc = $now ?? CarbonImmutable::now('UTC');
        $localNow = $nowUtc->setTimezone($timezone);
        $today = $localNow->toDateString();

        if (! $force && $household->last_group_digest_sent_on?->toDateString() === $today) {
            return false;
        }

        return $this->context->runInContext($household, function () use ($household, $localNow, $force): bool {
            $digestData = $this->gatherDigestData($household, $localNow);

            return $this->sendToGroupIfConfigured($household, $digestData, $localNow, $force);
        });
    }

    /**
     * Sends the shared household morning digest to the linked family Telegram group once per day.
     *
     * @param array<string, mixed> $digestData
     */
    public function sendToGroupIfConfigured(
        Household $household,
        array $digestData,
        CarbonImmutable $localNow,
        bool $force = false
    ): bool {
        $target = $household->telegram_digest_target ?: 'dm';
        if (! in_array($target, ['group', 'both'], true)) {
            return false;
        }

        if (empty($household->telegram_group_chat_id)) {
            return false;
        }

        $today = $localNow->toDateString();
        if (! $force && $household->last_group_digest_sent_on?->toDateString() === $today) {
            return false;
        }

        $message = DailyDigestNotification::formatTelegramMessage($household, $digestData);
        $this->telegramBot->sendMessage($household->telegram_group_chat_id, $message);

        $household->last_group_digest_sent_on = $localNow->startOfDay();
        $household->save();

        return true;
    }

    /**
     * Checks if current instant falls into user's configured quiet hours.
     */
    public function isInQuietHours(User $user, CarbonImmutable $now, string $timezone): bool
    {
        if (empty($user->quiet_hours_start) || empty($user->quiet_hours_end)) {
            return false;
        }

        $effectiveTime = $this->quietHoursCalculator->calculateEffectiveTime(
            $now,
            $user->quiet_hours_start,
            $user->quiet_hours_end,
            $timezone
        );

        return $effectiveTime->greaterThan($now);
    }

    /**
     * @return array{
     *     date: string,
     *     total_items: int,
     *     yesterday_spending: array{date: string, total: int, count: int, by_category: array<string, int>},
     *     budget_summary: array<int, array{name: string, spent: int, limit: int, percentage: float}>,
     *     due_bills: array<int, array{name: string, amount: int, due_date: string, is_overdue: bool}>,
     *     tasks: array<int, array{title: string, priority: string, due_date: string, is_overdue: bool}>,
     *     asset_dues: array<int, array{title: string, type: string, due_date: string, is_overdue: bool}>,
     *     alerts: array<int, array{title: string, message: string, level: string}>
     * }
     */
    public function gatherDigestData(Household $household, CarbonImmutable $localNow): array
    {
        $today = $localNow->startOfDay();
        $yesterdayDate = $today->subDay()->toDateString();
        $dueBills = [];
        $tasks = [];
        $assetDues = [];
        $yesterdaySpending = [
            'date' => $yesterdayDate,
            'total' => 0,
            'count' => 0,
            'by_category' => [],
        ];
        $budgetSummary = [];

        // 0. Yesterday's spending recap + current period budget %
        $tz = $household->timezone ?: 'Asia/Jakarta';
        if (config('modules.finance', true)) {
            $yesterdayTxs = Transaction::query()
                ->with('category')
                ->where('household_id', $household->id)
                ->where('type', TransactionType::Expense)
                ->whereDate('occurred_on', $yesterdayDate)
                ->get();

            $byCategory = [];
            foreach ($yesterdayTxs as $tx) {
                $catName = $tx->category !== null ? $tx->category->name : 'Lainnya';
                $byCategory[$catName] = ($byCategory[$catName] ?? 0) + (int) $tx->amount;
            }
            arsort($byCategory);

            $yesterdaySpending = [
                'date' => $yesterdayDate,
                'total' => (int) $yesterdayTxs->sum('amount'),
                'count' => $yesterdayTxs->count(),
                'by_category' => $byCategory,
            ];
        }

        if (config('modules.finance', true) && $household->hasActiveFinancePeriod()) {
            $resolver = PeriodResolver::for($household);
            $period = $resolver->forDate($localNow);
            $rows = $this->budgetService->getBudgetSummary($household, $period->key);

            foreach ($rows->filter(static fn (array $r): bool => $r['budget_amount'] > 0)->sortByDesc('percentage') as $r) {
                $budgetSummary[] = [
                    'name' => $r['category']->name,
                    'spent' => (int) $r['spent_amount'],
                    'limit' => (int) $r['budget_amount'],
                    'percentage' => (float) $r['percentage'],
                ];
            }
        }

        // A. Finance Planned Items (if module enabled)
        if (config('modules.finance', true)) {
            $plannedItems = PlannedItem::query()
                ->where('household_id', $household->id)
                ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
                ->whereDate('due_date', '<=', $today->toDateString())
                ->orderBy('due_date')
                ->take(10)
                ->get();

            foreach ($plannedItems as $item) {
                $itemDue = CarbonImmutable::parse($item->due_date->toDateString(), $tz)->startOfDay();
                $dueBills[] = [
                    'name' => $item->name,
                    'amount' => (int) $item->amount,
                    'due_date' => $itemDue->toDateString(),
                    'is_overdue' => $itemDue->lessThan($today),
                ];
            }
        }

        // B. Organizer Tasks (if module enabled)
        if (config('modules.organizer', true)) {
            $orgTasks = Task::query()
                ->where('household_id', $household->id)
                ->where('status', TaskStatus::Open)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $today->toDateString())
                ->orderBy('due_date')
                ->take(10)
                ->get();

            foreach ($orgTasks as $t) {
                $taskDue = CarbonImmutable::parse($t->due_date->toDateString(), $tz)->startOfDay();
                $tasks[] = [
                    'title' => $t->title,
                    'priority' => $t->priority->value ?? 'normal',
                    'due_date' => $taskDue->toDateString(),
                    'is_overdue' => $taskDue->lessThan($today),
                ];
            }
        }

        // C. Asset Maintenance Plans & Documents (if module enabled)
        if (config('modules.asset', true)) {
            $plans = MaintenancePlan::query()
                ->where('household_id', $household->id)
                ->where('is_active', true)
                ->whereNotNull('next_due_on')
                ->whereDate('next_due_on', '<=', $today->toDateString())
                ->where(function ($q) use ($today): void {
                    $q->whereNull('snoozed_until')
                        ->orWhereDate('snoozed_until', '<=', $today->toDateString());
                })
                ->whereHas('asset', fn ($q) => $q->where('status', AssetStatus::Active))
                ->orderBy('next_due_on')
                ->take(5)
                ->get();

            foreach ($plans as $p) {
                $effectiveDue = $p->snoozed_until !== null && $p->next_due_on !== null && $p->snoozed_until->greaterThan($p->next_due_on)
                    ? $p->snoozed_until
                    : $p->next_due_on;
                $planDue = CarbonImmutable::parse($effectiveDue->toDateString(), $tz)->startOfDay();
                $assetDues[] = [
                    'title' => $p->name,
                    'type' => __('Perawatan Aset'),
                    'due_date' => $planDue->toDateString(),
                    'is_overdue' => $planDue->lessThan($today),
                ];
            }
        }

        if (config('modules.asset', true)) {
            $docs = AssetDocument::query()
                ->where('household_id', $household->id)
                ->where('status', DocumentStatus::Active)
                ->whereNotNull('expires_on')
                ->whereDate('expires_on', '<=', $today->toDateString())
                ->orderBy('expires_on')
                ->take(5)
                ->get();

            foreach ($docs as $d) {
                $docDue = CarbonImmutable::parse($d->expires_on);
                $assetDues[] = [
                    'title' => $d->title,
                    'type' => __('Perpanjangan Dokumen'),
                    'due_date' => $docDue->toDateString(),
                    'is_overdue' => $docDue->lessThan($today),
                ];
            }
        }

        // D. Active alerts (top 3)
        $rawAlerts = $this->alertAggregator->for($household, 3);
        $alerts = [];
        foreach ($rawAlerts as $a) {
            $alerts[] = [
                'title' => $a->title,
                'message' => $a->body ?? $a->title,
                'level' => $a->level,
            ];
        }

        return [
            'date' => $localNow->translatedFormat('d F Y'),
            'total_items' => count($dueBills) + count($tasks) + count($assetDues) + count($alerts)
                + ($yesterdaySpending['total'] > 0 ? 1 : 0) + count($budgetSummary),
            'yesterday_spending' => $yesterdaySpending,
            'budget_summary' => $budgetSummary,
            'due_bills' => $dueBills,
            'tasks' => $tasks,
            'asset_dues' => $assetDues,
            'alerts' => $alerts,
        ];
    }
}
