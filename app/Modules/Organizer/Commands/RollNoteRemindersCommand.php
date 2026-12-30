<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Commands;

use App\Core\Models\Household;
use App\Core\Recurrence\Recurrence;
use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Models\Note;
use App\Modules\Organizer\Services\NoteReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

final class RollNoteRemindersCommand extends Command
{
    protected $signature = 'organizer:roll-note-reminders';

    protected $description = 'Advance recurring note reminders to their next scheduled occurrence.';

    public function handle(HouseholdContext $context, NoteReminderSyncService $syncService): int
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $rolled = 0;

        Household::query()->each(function (Household $household) use ($context, $syncService, $nowUtc, &$rolled): void {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $nowLocal = $nowUtc->setTimezone($tz);

            $context->runInContext($household, function () use ($household, $syncService, $nowUtc, $nowLocal, $tz, &$rolled): void {
                $notes = Note::withoutGlobalScope('privacy')
                    ->where('household_id', $household->id)
                    ->whereNull('archived_at')
                    ->where('reminder_enabled', true)
                    ->whereNotNull('reminder_rrule')
                    ->where('reminder_rrule', '!=', '')
                    ->whereNotNull('reminder_next_at')
                    ->where('reminder_next_at', '<=', $nowUtc)
                    ->get();

                foreach ($notes as $note) {
                    if ($note->reminder_rrule === null || $note->reminder_next_at === null) {
                        continue;
                    }

                    $localCurrent = $note->reminder_next_at->setTimezone($tz);
                    $timeStr = $note->reminder_time ?: $localCurrent->format('H:i');

                    try {
                        $nextLocal = Recurrence::next($note->reminder_rrule, $localCurrent, $nowLocal, false);
                    } catch (Throwable) {
                        continue;
                    }

                    if ($nextLocal === null) {
                        $note->reminder_enabled = false;
                        $note->reminder_next_at = null;
                        $note->save();
                        $syncService->cancel($note);
                        continue;
                    }

                    if (preg_match('/^(\d{2}):(\d{2})/', $timeStr, $tm) === 1) {
                        $nextLocal = $nextLocal->setTime((int) $tm[1], (int) $tm[2], 0);
                    }

                    $note->reminder_next_at = $nextLocal->setTimezone('UTC');
                    $note->save();
                    $syncService->sync($note);
                    $rolled++;
                }
            });
        });

        $this->info("Rolled {$rolled} recurring note reminder(s).");

        return self::SUCCESS;
    }
}
