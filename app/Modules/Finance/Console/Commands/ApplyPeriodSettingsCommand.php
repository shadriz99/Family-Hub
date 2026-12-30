<?php

declare(strict_types=1);

namespace App\Modules\Finance\Console\Commands;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Models\PlannedItem;
use Illuminate\Console\Command;

final class ApplyPeriodSettingsCommand extends Command
{
    protected $signature = 'finance:apply-period-settings';

    protected $description = 'Applies scheduled finance period settings at period boundaries';

    public function handle(HouseholdContext $context): int
    {
        $households = Household::query()->get();
        $updatedCount = 0;

        foreach ($households as $household) {
            if (! $household->hasActiveFinancePeriod()) {
                continue;
            }

            $updated = $context->runInContext($household, function () use ($household): int {
                $resolver = PeriodResolver::for($household);
                $current = $resolver->current();

                // Recompute period key for future non-historical planned items that are not yet paid
                $items = PlannedItem::query()
                    ->where('household_id', $household->id)
                    ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
                    ->where('due_date', '>=', $current->start->toDateString())
                    ->get();

                $n = 0;
                foreach ($items as $item) {
                    $newPeriod = $resolver->forDate($item->due_date)->key;
                    if ($item->period !== $newPeriod) {
                        $item->period = $newPeriod;
                        $item->save();
                        $n++;
                    }
                }

                return $n;
            });

            $updatedCount += $updated;
        }

        $this->info("Period settings checked. Updated {$updatedCount} future planned items.");

        return self::SUCCESS;
    }
}
