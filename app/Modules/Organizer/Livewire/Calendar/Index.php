<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Calendar;

use App\Core\Calendar\CalendarAggregator;
use App\Core\Calendar\CalendarItem;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\EventKind;
use App\Modules\Organizer\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Index extends Component
{
    #[Url]
    public string $view = 'month'; // month, agenda

    #[Url]
    public int $year;

    #[Url]
    public int $month;

    #[Url]
    public string $memberFilter = 'all'; // all, me, partner

    /** @var array<string, bool> */
    public array $sourceFilters = [
        'events' => true,
        'tasks' => true,
        'finance_planned' => true,
        'asset_maintenance' => true,
        'note_reminders' => true,
    ];

    public ?string $selectedDate = null;

    public bool $hideExportAmounts = true;

    // Calendar feed subscription modal
    public bool $showFeedModal = false;

    // Quick add event modal
    public bool $showEventModal = false;
    public string $eventTitle = '';
    public string $eventKind = 'event';
    public ?string $eventStartDate = null;
    public bool $eventAllDay = true;
    public ?string $eventLocation = null;
    public ?string $eventRrule = null;

    public function mount(): void
    {
        $tz = app(HouseholdContext::class)->current()->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);
        $this->year ??= $now->year;
        $this->month ??= $now->month;
        $this->selectedDate = $now->toDateString();
        $this->eventStartDate = $now->toDateString();
    }

    public function previousMonth(): void
    {
        $tz = app(HouseholdContext::class)->current()->timezone ?: 'Asia/Jakarta';
        $dt = CarbonImmutable::createFromDate($this->year, $this->month, 1, $tz)->subMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
    }

    public function nextMonth(): void
    {
        $tz = app(HouseholdContext::class)->current()->timezone ?: 'Asia/Jakarta';
        $dt = CarbonImmutable::createFromDate($this->year, $this->month, 1, $tz)->addMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
    }

    public function goToToday(): void
    {
        $tz = app(HouseholdContext::class)->current()->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);
        $this->year = $now->year;
        $this->month = $now->month;
        $this->selectedDate = $now->toDateString();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function toggleSource(string $key): void
    {
        $this->sourceFilters[$key] = ! ($this->sourceFilters[$key] ?? false);
    }

    public function enableCalendarFeed(): void
    {
        $household = app(HouseholdContext::class)->current();
        if ($household->calendar_feed_token === null || $household->calendar_feed_token === '') {
            $household->calendar_feed_token = Str::random(48);
            $household->save();
        }
    }

    public function regenerateCalendarFeed(): void
    {
        $household = app(HouseholdContext::class)->current();
        $household->calendar_feed_token = Str::random(48);
        $household->save();
    }

    public function disableCalendarFeed(): void
    {
        $household = app(HouseholdContext::class)->current();
        $household->calendar_feed_token = null;
        $household->save();
    }

    public function createQuickEvent(): void
    {
        $this->validate([
            'eventTitle' => ['required', 'string', 'max:150'],
            'eventStartDate' => ['required', 'date'],
            'eventKind' => ['required', 'in:event,birthday,anniversary'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();

        $rrule = match ($this->eventKind) {
            'birthday', 'anniversary' => 'FREQ=YEARLY',
            default => $this->eventRrule,
        };

        $tz = $household->timezone ?: 'Asia/Jakarta';

        Event::create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'kind' => EventKind::from($this->eventKind),
            'title' => trim($this->eventTitle),
            'start_date' => $this->eventStartDate,
            'end_date' => CarbonImmutable::parse($this->eventStartDate, $tz)->addDay()->toDateString(),
            'all_day' => $this->eventAllDay,
            'location' => $this->eventLocation,
            'rrule' => $rrule,
        ]);

        $this->eventTitle = '';
        $this->eventLocation = null;
        $this->showEventModal = false;
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $todayStr = CarbonImmutable::now($tz)->toDateString();

        // Active source keys
        $activeSources = array_keys(array_filter($this->sourceFilters));

        $calendarAggregator = app(CalendarAggregator::class);

        if ($this->view === 'agenda') {
            $from = CarbonImmutable::now($tz)->startOfDay();
            $to = $from->addDays(60)->endOfDay();
        } else {
            // Month view: include padding days to full 7-column grid
            $startOfMonth = CarbonImmutable::createFromDate($this->year, $this->month, 1, $tz)->startOfDay();
            $endOfMonth = $startOfMonth->endOfMonth()->endOfDay();

            // Monday as start of week (ISO-8601)
            $from = $startOfMonth->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
            $to = $endOfMonth->endOfWeek(CarbonImmutable::SUNDAY)->endOfDay();
        }

        /** @var Collection<int, CalendarItem> $allItems */
        $allItems = collect($calendarAggregator->between($household, $from, $to, $activeSources));

        // Filter by member
        if ($this->memberFilter === 'me') {
            $allItems = $allItems->filter(fn (CalendarItem $i) => $i->memberId === null || $i->memberId === $user->id);
        } elseif ($this->memberFilter === 'partner') {
            $allItems = $allItems->filter(fn (CalendarItem $i) => $i->memberId === null || $i->memberId !== $user->id);
        }

        // Group items by date string (YYYY-MM-DD) in household timezone
        $itemsByDate = $allItems->groupBy(
            fn (CalendarItem $item) => $item->allDay
                ? $item->start->toDateString()
                : $item->start->setTimezone($tz)->toDateString()
        );

        // Build grid of days for month view
        $gridDays = [];
        if ($this->view === 'month') {
            $cursor = $from;
            while ($cursor->lte($to)) {
                $dateKey = $cursor->toDateString();
                $gridDays[] = [
                    'date' => $cursor,
                    'dateString' => $dateKey,
                    'isCurrentMonth' => $cursor->month === $this->month,
                    'isToday' => $dateKey === $todayStr,
                    'items' => $itemsByDate->get($dateKey, collect()),
                ];
                $cursor = $cursor->addDay();
            }
        }

        // Selected date items
        $selectedDateItems = $this->selectedDate ? $itemsByDate->get($this->selectedDate, collect()) : collect();

        $monthName = CarbonImmutable::createFromDate($this->year, $this->month, 1, $tz)->translatedFormat('F Y');

        $exportFrom = $this->view === 'agenda'
            ? CarbonImmutable::now($tz)->startOfDay()
            : CarbonImmutable::createFromDate($this->year, $this->month, 1, $tz)->startOfDay();
        $exportTo = $exportFrom->addMonths(3);

        $exportParams = [
            'from' => $exportFrom->toDateString(),
            'to' => $exportTo->toDateString(),
            'hide_amounts' => $this->hideExportAmounts ? '1' : '0',
        ];
        if ($activeSources !== []) {
            $exportParams['sources'] = $activeSources;
        }
        if ($this->memberFilter === 'me') {
            $exportParams['member'] = $user->id;
        }
        $exportUrl = route('organizer.calendar.export', $exportParams);

        $hasExportableItems = $allItems->isNotEmpty()
            || collect($calendarAggregator->between($household, $exportFrom, $exportTo->endOfDay(), $activeSources))->isNotEmpty();

        $feedToken = $household->calendar_feed_token;
        $feedUrl = $feedToken !== null && $feedToken !== ''
            ? route('calendar.feed', ['token' => $feedToken])
            : null;
        $googleCalendarSubscribeUrl = $feedUrl !== null
            ? 'https://calendar.google.com/calendar/r?cid='.urlencode($feedUrl)
            : null;

        return view('modules.organizer.calendar.index', [
            'gridDays' => $gridDays,
            'itemsByDate' => $itemsByDate,
            'selectedDateItems' => $selectedDateItems,
            'monthName' => $monthName,
            'exportUrl' => $exportUrl,
            'hasExportableItems' => $hasExportableItems,
            'feedUrl' => $feedUrl,
            'googleCalendarSubscribeUrl' => $googleCalendarSubscribeUrl,
        ])->layout('layouts.app', ['title' => 'Kalender Terpadu']);
    }
}
