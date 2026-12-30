<?php

declare(strict_types=1);

namespace App\Modules\Asset\Commands;

use App\Core\Models\Household;
use App\Core\Services\ReminderService;
use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Models\Asset;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

final class SendOdometerRemindersCommand extends Command
{
    protected $signature = 'assets:odometer-reminders';
    protected $description = 'Schedule odometer update reminders for active metered assets stale >= 25 days';

    public function handle(HouseholdContext $context, ReminderService $reminderService): int
    {
        if (! config('modules.asset', true)) {
            $this->info('Asset module is disabled; skipping odometer reminders.');

            return self::SUCCESS;
        }

        $this->info('Scheduling odometer update reminders...');

        $households = Household::all();
        $scheduledCount = 0;

        foreach ($households as $household) {
            $context->runInContext($household, function () use ($household, $reminderService, &$scheduledCount): void {
                try {
                    $tz = $household->timezone ?: 'Asia/Jakarta';
                    $localNow = CarbonImmutable::now($tz);
                    $today = CarbonImmutable::parse($localNow->toDateString(), $tz)->startOfDay();
                    $cutoff = $today->subDays(25);
                    $remindAtUtc = $today->setTime(8, 0, 0)->setTimezone('UTC');
                    $monthKey = 'odometer_reminder_' . $today->format('Y-m');

                    $staleAssets = Asset::query()
                        ->where('household_id', $household->id)
                        ->where('status', AssetStatus::Active)
                        ->whereNotNull('meter_unit')
                        ->where(function ($query) use ($cutoff): void {
                            $query->where('meter_updated_on', '<=', $cutoff->toDateString())
                                ->orWhere(function ($q) use ($cutoff): void {
                                    $q->whereNull('meter_updated_on')
                                        ->where('created_at', '<=', $cutoff->endOfDay()->setTimezone('UTC'));
                                });
                        })
                        ->get();

                    foreach ($staleAssets as $asset) {
                        $unitLabel = $asset->meter_unit?->label() ?? 'km';
                        $lastInfo = $asset->meter_updated_on !== null
                            ? 'terakhir diperbarui ' . $asset->meter_updated_on->translatedFormat('d M Y')
                            : 'belum pernah diperbarui';

                        $reminderService->schedule(
                            household: $household,
                            remindable: $asset,
                            key: $monthKey,
                            payload: [
                                'title' => "Perbarui meter {$asset->name}",
                                'body' => "Angka meter ({$unitLabel}) {$lastInfo}. Catat pembacaan terbaru agar jadwal perawatan tetap akurat.",
                                'url' => "/assets/{$asset->id}",
                                'remind_at' => $remindAtUtc,
                            ],
                        );

                        $scheduledCount++;
                        $this->line("Reminder scheduled for {$asset->name}");
                    }
                } catch (Throwable $e) {
                    $this->error("Failed for household {$household->id}: {$e->getMessage()}");
                }
            });
        }

        $this->info("Scheduled {$scheduledCount} odometer reminder(s).");

        return self::SUCCESS;
    }
}
