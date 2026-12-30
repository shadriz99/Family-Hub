<?php

declare(strict_types=1);

namespace App\Modules\Asset\Services;

use App\Core\Enums\ReminderStatus;
use App\Core\Models\Household;
use App\Core\Models\Reminder;
use App\Core\Services\ReminderService;
use App\Models\User;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Models\AssetDocument;
use Carbon\CarbonImmutable;

final class DocumentReminderSync
{
    public const REMINDER_KEY = 'document_expiry';

    public const DEFAULT_REMIND_DAYS = 30;

    public function __construct(
        private readonly ReminderService $reminderService,
    ) {
    }

    /**
     * Resolve effective lead days from a document's remind_days array (default 30).
     */
    public static function leadDays(AssetDocument $document): int
    {
        $days = $document->remind_days;
        if (! is_array($days) || $days === []) {
            return self::DEFAULT_REMIND_DAYS;
        }

        $valid = array_values(array_filter(
            array_map(static fn (mixed $d): int => (int) $d, $days),
            static fn (int $d): bool => $d >= 0
        ));

        if ($valid === []) {
            return self::DEFAULT_REMIND_DAYS;
        }

        return max($valid);
    }

    /**
     * Schedule, update, or cancel the expiry reminder for a document.
     */
    public function sync(Household $household, AssetDocument $document, ?User $actor = null): void
    {
        if ($document->status !== DocumentStatus::Active || $document->expires_on === null) {
            $this->cancel($document);

            return;
        }

        $remindDays = self::leadDays($document);
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $remindAtLocal = CarbonImmutable::parse($document->expires_on->toDateString(), $tz)
            ->subDays($remindDays)
            ->setTime(8, 0, 0);

        $this->reminderService->schedule(
            household: $household,
            remindable: $document,
            key: self::REMINDER_KEY,
            payload: [
                'title' => "Dokumen {$document->title} akan berakhir",
                'body' => 'Masa berlaku sampai ' . $document->expires_on->translatedFormat('d M Y') . " (H-{$remindDays} hari).",
                'url' => "/assets/documents/{$document->id}",
                'remind_at' => $remindAtLocal->setTimezone('UTC'),
            ],
            actor: $actor,
        );
    }

    /**
     * Cancel any scheduled expiry reminder for a document.
     */
    public function cancel(AssetDocument $document): void
    {
        $reminders = Reminder::query()
            ->where('household_id', $document->household_id)
            ->where('remindable_type', $document->getMorphClass())
            ->where('remindable_id', (string) $document->getKey())
            ->where('key', self::REMINDER_KEY)
            ->where('status', ReminderStatus::Scheduled)
            ->get();

        foreach ($reminders as $reminder) {
            $this->reminderService->cancel($reminder);
        }
    }
}
