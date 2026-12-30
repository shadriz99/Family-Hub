<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Services;

use App\Core\Enums\ReminderStatus;
use App\Core\Models\Household;
use App\Core\Models\Reminder;
use App\Core\Services\ReminderService;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Models\Note;
use Illuminate\Support\Str;

final readonly class NoteReminderSyncService
{
    public const REMINDER_KEY = 'note_reminder';

    public function __construct(
        private ReminderService $reminderService,
        private HouseholdContext $householdContext,
    ) {
    }

    public function sync(Note $note, ?User $actor = null): void
    {
        $household = Household::query()->find($note->household_id);
        if ($household === null) {
            return;
        }

        if (! $note->reminder_enabled || $note->reminder_next_at === null || $note->archived_at !== null || $note->trashed()) {
            $this->cancel($note);

            return;
        }

        $recipientUserId = ($note->is_private || $note->reminder_audience === 'creator')
            ? $note->created_by
            : null;

        $bodyPreview = Str::limit(trim(strip_tags((string) $note->body)), 160);

        $this->reminderService->schedule(
            $household,
            $note,
            self::REMINDER_KEY,
            [
                'title' => '📌 Catatan: ' . ($note->title ?: 'Tanpa Judul'),
                'body' => $bodyPreview !== '' ? $bodyPreview : 'Pengingat rutin dari Catatan Keluarga.',
                'url' => "/organizer/notes/{$note->id}",
                'remind_at' => $note->reminder_next_at,
                'recipient_user_id' => $recipientUserId,
            ],
            $actor,
        );
    }

    public function cancel(Note $note): void
    {
        $household = Household::query()->find($note->household_id);
        if ($household === null) {
            return;
        }

        $this->householdContext->runInContext($household, function () use ($household, $note): void {
            $reminder = Reminder::query()
                ->where('household_id', $household->id)
                ->where('remindable_type', $note->getMorphClass())
                ->where('remindable_id', $note->id)
                ->where('key', self::REMINDER_KEY)
                ->where('status', '!=', ReminderStatus::Cancelled)
                ->first();

            if ($reminder !== null) {
                $this->reminderService->cancel($reminder);
            }
        });
    }
}
