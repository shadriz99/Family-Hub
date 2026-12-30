<?php

declare(strict_types=1);

namespace App\Modules\Finance\Console\Commands;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Services\FinanceReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class MarkOverduePlannedItemsCommand extends Command
{
    protected $signature = 'finance:mark-overdue';

    protected $description = 'Schedules overdue reminders for unpaid past-due PlannedItems';

    public function handle(
        FinanceReminderService $reminderService,
        HouseholdContext $context,
    ): int {
        $households = Household::query()->get();
        $count = 0;

        foreach ($households as $household) {
            $processed = $context->runInContext($household, function () use ($household, $reminderService): int {
                $today = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();

                $overdueItems = PlannedItem::query()
                    ->where('household_id', $household->id)
                    ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
                    ->where('due_date', '<', $today)
                    ->get();

                $n = 0;
                foreach ($overdueItems as $item) {
                    $reminderService->scheduleForItem($item);
                    $n++;
                }

                return $n;
            });

            $count += $processed;
        }

        $this->info("Processed {$count} overdue planned items.");

        return self::SUCCESS;
    }
}
