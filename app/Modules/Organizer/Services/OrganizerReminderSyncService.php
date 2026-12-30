<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Services;

use App\Core\Enums\ReminderStatus;
use App\Core\Models\Household;
use App\Core\Models\Reminder;
use App\Core\Recurrence\Recurrence;
use App\Core\Services\ReminderService;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\TaskReminderOffset;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Event;
use App\Modules\Organizer\Models\Task;
use Carbon\CarbonImmutable;

final class OrganizerReminderSyncService
{
    public const TASK_DUE_KEY = 'task_due';

    public const EVENT_OFFSET_KEY_PREFIX = 'event_offset_';

    public function __construct(
        private readonly ReminderService $reminderService,
        private readonly HouseholdContext $householdContext,
    ) {
    }

    public function syncTaskReminder(Task $task, ?Household $household = null, ?User $actor = null): void
    {
        $household ??= $this->householdContext->current();

        if (
            $task->trashed()
            || $task->status !== TaskStatus::Open
            || $task->due_date === null
            || $task->reminder_offset === null
        ) {
            $this->cancelTaskReminders($task, $household);

            return;
        }

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $dueDateLocal = CarbonImmutable::parse($task->due_date->toDateString(), $tz);

        $dueDateTimeLocal = $task->due_time !== null && trim($task->due_time) !== ''
            ? $dueDateLocal->setTimeFromTimeString($task->due_time)
            : $dueDateLocal->setTime(8, 0, 0);

        $remindAtLocal = match ($task->reminder_offset) {
            TaskReminderOffset::AtDue => $dueDateTimeLocal,
            TaskReminderOffset::OneHourBefore => $dueDateTimeLocal->subHour(),
            TaskReminderOffset::OneDayBefore0800 => $dueDateLocal->subDay()->setTime(8, 0, 0),
        };

        $dueTimeSuffix = $task->due_time !== null && trim($task->due_time) !== ''
            ? ' pukul ' . substr($task->due_time, 0, 5)
            : '';

        $body = $task->description !== null && trim($task->description) !== ''
            ? trim($task->description)
            : 'Jatuh tempo ' . $dueDateLocal->translatedFormat('d M Y') . $dueTimeSuffix;

        $this->reminderService->schedule(
            household: $household,
            remindable: $task,
            key: self::TASK_DUE_KEY,
            payload: [
                'title' => "Tugas: {$task->title}",
                'body' => $body,
                'url' => "/organizer/tasks/{$task->id}",
                'remind_at' => $remindAtLocal->setTimezone('UTC'),
                'recipient_user_id' => $task->assignee_user_id,
            ],
            actor: $actor,
        );
    }

    public function cancelTaskReminders(Task $task, ?Household $household = null): void
    {
        $household ??= $this->householdContext->current();

        $this->householdContext->runInContext($household, function () use ($task, $household): void {
            $reminders = Reminder::query()
                ->where('household_id', $household->id)
                ->where('remindable_type', $task->getMorphClass())
                ->where('remindable_id', (string) $task->getKey())
                ->where('status', ReminderStatus::Scheduled)
                ->get();

            foreach ($reminders as $reminder) {
                $this->reminderService->cancel($reminder);
            }
        });
    }

    public function syncEventReminders(Event $event, ?Household $household = null, ?User $actor = null): void
    {
        $household ??= $this->householdContext->current();

        $rawOffsets = $event->reminder_offsets;
        if ($event->trashed() || ! is_array($rawOffsets) || $rawOffsets === []) {
            $this->cancelEventReminders($event, $household);

            return;
        }

        /** @var list<int> $offsets */
        $offsets = array_values(array_unique(array_filter(
            array_map(static fn (mixed $v): int => (int) $v, $rawOffsets),
            static fn (int $minutes): bool => $minutes >= 0,
        )));

        if ($offsets === []) {
            $this->cancelEventReminders($event, $household);

            return;
        }

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $occurrenceLocal = $this->resolveNextEventOccurrenceLocal($event, $tz);

        if ($occurrenceLocal === null) {
            $this->cancelEventReminders($event, $household);

            return;
        }

        $activeKeys = [];

        $bodyParts = [];
        if ($event->all_day) {
            $bodyParts[] = $occurrenceLocal->translatedFormat('d M Y') . ' (Sepanjang hari)';
        } else {
            $bodyParts[] = $occurrenceLocal->translatedFormat('d M Y, H:i');
        }
        if ($event->location !== null && trim($event->location) !== '') {
            $bodyParts[] = 'Lokasi: ' . trim($event->location);
        }
        $body = implode(' · ', $bodyParts);

        foreach ($offsets as $minutes) {
            $key = self::EVENT_OFFSET_KEY_PREFIX . $minutes;
            $activeKeys[] = $key;

            $remindAtUtc = $occurrenceLocal->subMinutes($minutes)->setTimezone('UTC');

            $this->reminderService->schedule(
                household: $household,
                remindable: $event,
                key: $key,
                payload: [
                    'title' => "Acara: {$event->title}",
                    'body' => $body,
                    'url' => "/organizer/events/{$event->id}",
                    'remind_at' => $remindAtUtc,
                    'recipient_user_id' => $event->for_user_id,
                ],
                actor: $actor,
            );
        }

        // Cancel any previously scheduled offset keys that were removed
        $this->householdContext->runInContext($household, function () use ($event, $household, $activeKeys): void {
            $staleReminders = Reminder::query()
                ->where('household_id', $household->id)
                ->where('remindable_type', $event->getMorphClass())
                ->where('remindable_id', (string) $event->getKey())
                ->where('status', ReminderStatus::Scheduled)
                ->whereNotIn('key', $activeKeys)
                ->get();

            foreach ($staleReminders as $reminder) {
                $this->reminderService->cancel($reminder);
            }
        });
    }

    public function cancelEventReminders(Event $event, ?Household $household = null): void
    {
        $household ??= $this->householdContext->current();

        $this->householdContext->runInContext($household, function () use ($event, $household): void {
            $reminders = Reminder::query()
                ->where('household_id', $household->id)
                ->where('remindable_type', $event->getMorphClass())
                ->where('remindable_id', (string) $event->getKey())
                ->where('status', ReminderStatus::Scheduled)
                ->get();

            foreach ($reminders as $reminder) {
                $this->reminderService->cancel($reminder);
            }
        });
    }

    private function resolveNextEventOccurrenceLocal(Event $event, string $tz): ?CarbonImmutable
    {
        $startDateLocal = CarbonImmutable::parse($event->start_date->toDateString(), $tz);

        if ($event->rrule !== null && trim($event->rrule) !== '') {
            $todayLocal = CarbonImmutable::now($tz)->startOfDay();
            $nextDate = Recurrence::next($event->rrule, $startDateLocal, $todayLocal, true);

            if ($nextDate === null) {
                return null;
            }

            if ($event->all_day || $event->start_at === null) {
                return $nextDate->setTime(8, 0, 0);
            }

            $startAtLocal = $event->start_at->setTimezone($tz);

            return $nextDate->setTime($startAtLocal->hour, $startAtLocal->minute, 0);
        }

        if ($event->all_day || $event->start_at === null) {
            return $startDateLocal->setTime(8, 0, 0);
        }

        return $event->start_at->setTimezone($tz);
    }
}
