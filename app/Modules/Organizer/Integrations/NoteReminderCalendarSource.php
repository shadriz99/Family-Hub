<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Integrations;

use App\Core\Calendar\CalendarItem;
use App\Core\Calendar\CalendarSource;
use App\Core\Models\Household;
use App\Core\Recurrence\Recurrence;
use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Models\Note;
use Carbon\CarbonImmutable;
use Throwable;

final class NoteReminderCalendarSource implements CalendarSource
{
    public function key(): string
    {
        return 'note_reminders';
    }

    public function label(): string
    {
        return 'Pengingat Catatan';
    }

    public function items(Household $h, CarbonImmutable $from, CarbonImmutable $to): iterable
    {
        if (! config('modules.organizer', false)) {
            return [];
        }

        return app(HouseholdContext::class)->runInContext($h, function () use ($h, $from, $to): iterable {
            try {
                $tz = $h->timezone ?: 'Asia/Jakarta';
                $fromLocal = $from->setTimezone($tz)->startOfDay();
                $toLocal = $to->setTimezone($tz)->endOfDay();

                // Note's global privacy scope ensures unauthenticated feeds never leak private notes.
                $notes = Note::query()
                    ->where('household_id', $h->id)
                    ->whereNull('archived_at')
                    ->where('reminder_enabled', true)
                    ->whereNotNull('reminder_next_at')
                    ->get();

                $items = [];

                foreach ($notes as $note) {
                    if ($note->reminder_next_at === null) {
                        continue;
                    }

                    $dtstart = $note->reminder_next_at->setTimezone($tz);
                    $title = '📌 ' . ($note->title ?: 'Catatan');
                    $memberId = $note->reminder_audience === 'creator' ? $note->created_by : null;

                    if ($note->reminder_rrule !== null && $note->reminder_rrule !== '') {
                        $occurrences = Recurrence::occurrencesBetween(
                            $note->reminder_rrule,
                            $dtstart,
                            $fromLocal,
                            $toLocal,
                            60,
                        );

                        foreach ($occurrences as $occ) {
                            $timeStr = $note->reminder_time ?: $dtstart->format('H:i');
                            if (preg_match('/^(\d{2}):(\d{2})/', $timeStr, $tm) === 1) {
                                $occ = $occ->setTime((int) $tm[1], (int) $tm[2], 0);
                            }

                            $items[] = new CalendarItem(
                                uid: "org_note_reminder_{$note->id}_{$occ->toDateString()}",
                                sourceKey: $this->key(),
                                title: $title,
                                start: $occ,
                                end: $occ->addMinutes(30),
                                allDay: false,
                                color: '#7c3aed',
                                url: "/organizer/notes/{$note->id}",
                                status: 'scheduled',
                                description: $note->body,
                                memberId: $memberId,
                            );
                        }
                    } elseif ($dtstart->gte($fromLocal) && $dtstart->lte($toLocal)) {
                        $items[] = new CalendarItem(
                            uid: "org_note_reminder_{$note->id}",
                            sourceKey: $this->key(),
                            title: $title,
                            start: $dtstart,
                            end: $dtstart->addMinutes(30),
                            allDay: false,
                            color: '#7c3aed',
                            url: "/organizer/notes/{$note->id}",
                            status: 'scheduled',
                            description: $note->body,
                            memberId: $memberId,
                        );
                    }
                }

                return $items;
            } catch (Throwable) {
                return [];
            }
        });
    }
}
