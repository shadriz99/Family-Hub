<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Integrations;

use App\Core\Calendar\CalendarItem;
use App\Core\Calendar\CalendarSource;
use App\Core\Models\Household;
use App\Core\Recurrence\Recurrence;
use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Enums\EventKind;
use App\Modules\Organizer\Models\Event;
use App\Modules\Organizer\Models\EventException;
use Carbon\CarbonImmutable;
use Throwable;

final class OrganizerEventCalendarSource implements CalendarSource
{
    public function key(): string
    {
        return 'events';
    }

    public function label(): string
    {
        return 'Acara Keluarga';
    }

    public function items(Household $h, CarbonImmutable $from, CarbonImmutable $to): iterable
    {
        if (! config('modules.organizer', false)) {
            return [];
        }

        return app(HouseholdContext::class)->runInContext($h, function () use ($h, $from, $to): iterable {
            try {
                $tz = $h->timezone ?: 'Asia/Jakarta';
                $fromLocal = $from->setTimezone($tz);
                $toLocal = $to->setTimezone($tz);

                $events = Event::query()
                    ->with('exceptions')
                    ->where('household_id', $h->id)
                    ->get();

                $items = [];

                foreach ($events as $event) {
                    $exceptionsByDate = $event->exceptions->keyBy(fn (EventException $e): string => $e->original_date->toDateString());

                    if (! empty($event->rrule)) {
                        // Expanding recurring event (BR-ORG-030)
                        $dtstart = CarbonImmutable::parse($event->start_date->toDateString(), $tz);
                        // Look slightly wider so rescheduled exceptions landing in range are included
                        $occurrences = Recurrence::occurrencesBetween(
                            $event->rrule,
                            $dtstart,
                            $fromLocal->subDays(31),
                            $toLocal->addDays(31),
                        );

                        foreach ($occurrences as $occ) {
                            $dateStr = $occ->toDateString();
                            $effectiveDate = $occ;
                            $overrideTitle = null;
                            $overrideStartTime = null;
                            $overrideEndTime = null;

                            // Check exception
                            if ($exceptionsByDate->has($dateStr)) {
                                /** @var EventException $ex */
                                $ex = $exceptionsByDate->get($dateStr);
                                if ($ex->is_cancelled) {
                                    continue;
                                }

                                if (is_array($ex->override)) {
                                    if (! empty($ex->override['new_date'])) {
                                        $effectiveDate = CarbonImmutable::parse((string) $ex->override['new_date'], $tz);
                                    }
                                    if (! empty($ex->override['title'])) {
                                        $overrideTitle = (string) $ex->override['title'];
                                    }
                                    if (! empty($ex->override['start_time'])) {
                                        $overrideStartTime = (string) $ex->override['start_time'];
                                    }
                                    if (! empty($ex->override['end_time'])) {
                                        $overrideEndTime = (string) $ex->override['end_time'];
                                    }
                                }
                            }

                            if ($effectiveDate->lt($fromLocal->startOfDay()) || $effectiveDate->gt($toLocal->endOfDay())) {
                                continue;
                            }

                            $title = $overrideTitle ?? $event->title;
                            if ($overrideTitle === null) {
                                if ($event->kind === EventKind::Birthday && $event->birth_year) {
                                    $age = $effectiveDate->year - $event->birth_year;
                                    $title = "🎂 Ulang tahun {$event->title} ({$age} thn)";
                                } elseif ($event->kind === EventKind::Birthday) {
                                    $title = "🎂 Ulang tahun {$event->title}";
                                } elseif ($event->kind === EventKind::Anniversary) {
                                    $title = "💍 Anniversary {$event->title}";
                                }
                            }

                            if (! $event->all_day && ($event->start_at !== null || $overrideStartTime !== null)) {
                                $baseStartLocal = $event->start_at?->setTimezone($tz);
                                $occStart = $overrideStartTime !== null
                                    ? $effectiveDate->setTimeFromTimeString($overrideStartTime)
                                    : ($baseStartLocal !== null
                                        ? $effectiveDate->setTime($baseStartLocal->hour, $baseStartLocal->minute, 0)
                                        : $effectiveDate->setTime(9, 0, 0));

                                if ($overrideEndTime !== null) {
                                    $occEnd = $effectiveDate->setTimeFromTimeString($overrideEndTime);
                                    if ($occEnd->lt($occStart)) {
                                        $occEnd = $occStart->addHour();
                                    }
                                } elseif ($baseStartLocal !== null && $event->end_at !== null) {
                                    $durationSeconds = max(0, (int) $baseStartLocal->diffInSeconds($event->end_at->setTimezone($tz)));
                                    $occEnd = $occStart->addSeconds($durationSeconds > 0 ? $durationSeconds : 3600);
                                } else {
                                    $occEnd = $occStart->addHour();
                                }
                            } else {
                                $occStart = $effectiveDate->startOfDay();
                                $occEnd = $effectiveDate->endOfDay();
                            }

                            $items[] = new CalendarItem(
                                uid: "org_event_{$event->id}_{$dateStr}",
                                sourceKey: $this->key(),
                                title: $title,
                                start: $occStart,
                                end: $occEnd,
                                allDay: $event->all_day,
                                color: $event->color ?: '#4f46e5',
                                url: "/organizer/events/{$event->id}",
                                status: 'confirmed',
                                description: $event->description,
                                memberId: $event->for_user_id,
                            );
                        }
                    } else {
                        // Single (or multi-day) event
                        $eventStartDate = CarbonImmutable::parse($event->start_date->toDateString(), $tz)->startOfDay();
                        $eventEndDate = $event->end_date !== null
                            ? CarbonImmutable::parse($event->end_date->toDateString(), $tz)->endOfDay()
                            : $eventStartDate->endOfDay();

                        if ($eventStartDate->lte($toLocal->endOfDay()) && $eventEndDate->gte($fromLocal->startOfDay())) {
                            $items[] = new CalendarItem(
                                uid: "org_event_{$event->id}",
                                sourceKey: $this->key(),
                                title: $event->title,
                                start: $event->start_at !== null ? $event->start_at->setTimezone($tz) : $eventStartDate,
                                end: $event->end_at !== null ? $event->end_at->setTimezone($tz) : $eventEndDate,
                                allDay: $event->all_day,
                                color: $event->color ?: '#4f46e5',
                                url: "/organizer/events/{$event->id}",
                                status: 'confirmed',
                                description: $event->description,
                                memberId: $event->for_user_id,
                            );
                        }
                    }
                }

                return $items;
            } catch (Throwable) {
                return [];
            }
        });
    }
}
