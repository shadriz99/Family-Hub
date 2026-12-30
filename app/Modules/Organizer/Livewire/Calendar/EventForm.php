<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Calendar;

use App\Core\Models\HouseholdMember;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\EventKind;
use App\Modules\Organizer\Models\Event;
use App\Modules\Organizer\Models\EventException;
use App\Modules\Organizer\Services\OrganizerReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class EventForm extends Component
{
    #[Locked]
    public ?string $eventId = null;

    public string $kind = 'event';
    public string $title = '';
    public ?string $description = null;
    public ?string $location = null;
    public bool $all_day = true;
    public string $start_date = '';
    public ?string $end_date = null;
    public ?string $start_time = '09:00';
    public ?string $end_time = '10:00';
    public string $recurrencePreset = 'none'; // none, daily, weekly, monthly, yearly, custom
    public ?string $customRrule = null;
    public ?string $for_user_id = null;
    public string $color = '#4f46e5';

    /** @var list<int> */
    public array $reminder_offsets = [];

    public ?int $birth_year = null;

    // EventException form fields (for recurring events)
    public string $exceptionDate = '';
    public string $exceptionAction = 'cancel'; // cancel, reschedule
    public ?string $exceptionNewDate = null;
    public ?string $exceptionOverrideTitle = null;
    public ?string $exceptionStartTime = null;
    public ?string $exceptionEndTime = null;
    public ?string $exceptionStatusMessage = null;

    /** @var array<int, string> */
    public const REMINDER_OFFSET_OPTIONS = [
        0 => 'Saat acara mulai',
        15 => '15 menit sebelum',
        60 => '1 jam sebelum',
        1440 => '1 hari sebelum',
        2880 => '2 hari sebelum',
    ];

    /** @var list<string> */
    public const COLOR_PRESETS = [
        '#4f46e5',
        '#28543e',
        '#0284c7',
        '#d97706',
        '#e11d48',
        '#7c3aed',
        '#0d9488',
    ];

    public function mount(?string $id = null): void
    {
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $todayStr = CarbonImmutable::now($tz)->toDateString();

        if ($id !== null) {
            /** @var Event $event */
            $event = Event::query()
                ->where('household_id', $household->id)
                ->findOrFail($id);

            $this->eventId = $event->id;
            $this->kind = $event->kind->value;
            $this->title = $event->title;
            $this->description = $event->description;
            $this->location = $event->location;
            $this->all_day = $event->all_day;
            $this->start_date = $event->start_date->toDateString();
            $this->end_date = $event->end_date?->toDateString();
            $this->for_user_id = $event->for_user_id;
            $this->color = $event->color ?: '#4f46e5';
            $this->birth_year = $event->birth_year;

            if (! $event->all_day && $event->start_at !== null) {
                $startLocal = $event->start_at->setTimezone($tz);
                $this->start_time = $startLocal->format('H:i');
                $this->end_time = $event->end_at !== null
                    ? $event->end_at->setTimezone($tz)->format('H:i')
                    : $startLocal->addHour()->format('H:i');
            }

            if ($event->rrule !== null && $event->rrule !== '') {
                $this->customRrule = $event->rrule;
                $this->recurrencePreset = match ($event->rrule) {
                    'FREQ=DAILY' => 'daily',
                    'FREQ=WEEKLY' => 'weekly',
                    'FREQ=MONTHLY' => 'monthly',
                    'FREQ=YEARLY' => 'yearly',
                    default => 'custom',
                };
            }

            if (is_array($event->reminder_offsets)) {
                $this->reminder_offsets = array_values(array_map(static fn (mixed $v): int => (int) $v, $event->reminder_offsets));
            }

            $this->exceptionDate = $todayStr;
        } else {
            $requestedDate = request()->query('date');
            $this->start_date = is_string($requestedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate) === 1
                ? $requestedDate
                : $todayStr;
            $this->end_date = $this->start_date;
            $this->exceptionDate = $this->start_date;
        }
    }

    public function updatedKind(string $value): void
    {
        if (in_array($value, ['birthday', 'anniversary'], true)) {
            $this->all_day = true;
            if ($this->recurrencePreset === 'none') {
                $this->recurrencePreset = 'yearly';
            }
        }
    }

    public function save(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        $this->for_user_id = $this->for_user_id !== '' ? $this->for_user_id : null;
        $this->end_date = $this->end_date !== '' ? $this->end_date : null;
        $this->start_time = $this->start_time !== '' ? $this->start_time : null;
        $this->end_time = $this->end_time !== '' ? $this->end_time : null;
        $this->customRrule = $this->customRrule !== '' ? $this->customRrule : null;
        $this->location = $this->location !== null && trim($this->location) !== '' ? trim($this->location) : null;
        $this->description = $this->description !== null && trim($this->description) !== '' ? trim($this->description) : null;
        $this->reminder_offsets = array_values(array_unique(array_map(
            static fn (mixed $v): int => (int) $v,
            $this->reminder_offsets,
        )));

        $rules = [
            'kind' => ['required', Rule::enum(EventKind::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:200'],
            'all_day' => ['boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => [$this->all_day ? 'nullable' : 'required', 'nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'recurrencePreset' => ['required', 'in:none,daily,weekly,monthly,yearly,custom'],
            'customRrule' => ['nullable', 'string', 'max:255'],
            'for_user_id' => [
                'nullable',
                'string',
                Rule::exists('household_members', 'user_id')->where('household_id', $household->id),
            ],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'reminder_offsets' => ['array'],
            'reminder_offsets.*' => ['integer', 'min:0', 'max:43200'],
            'birth_year' => ['nullable', 'integer', 'min:1900', 'max:' . ((int) CarbonImmutable::now($tz)->year + 1)],
        ];

        $this->validate($rules);

        $rrule = match ($this->recurrencePreset) {
            'daily' => 'FREQ=DAILY',
            'weekly' => 'FREQ=WEEKLY',
            'monthly' => 'FREQ=MONTHLY',
            'yearly' => 'FREQ=YEARLY',
            'custom' => $this->customRrule,
            default => null,
        };

        $startDateLocal = CarbonImmutable::parse($this->start_date, $tz);
        $endDateLocal = $this->end_date !== null
            ? CarbonImmutable::parse($this->end_date, $tz)
            : $startDateLocal;

        $startAtUtc = null;
        $endAtUtc = null;

        if (! $this->all_day) {
            $startTimeStr = $this->start_time ?? '09:00';
            $startLocal = $startDateLocal->setTimeFromTimeString($startTimeStr);

            if ($this->end_time !== null) {
                $endLocal = $endDateLocal->setTimeFromTimeString($this->end_time);
                if ($endLocal->lessThan($startLocal)) {
                    $endLocal = $startLocal->addHour();
                }
            } else {
                $endLocal = $startLocal->addHour();
            }

            $startAtUtc = $startLocal->setTimezone('UTC');
            $endAtUtc = $endLocal->setTimezone('UTC');
        }

        $savedEvent = DB::transaction(function () use ($household, $user, $rrule, $startDateLocal, $endDateLocal, $startAtUtc, $endAtUtc): Event {
            if ($this->eventId !== null) {
                /** @var Event $event */
                $event = Event::query()
                    ->where('household_id', $household->id)
                    ->findOrFail($this->eventId);
            } else {
                $event = new Event();
                $event->household_id = $household->id;
                $event->created_by = $user->id;
            }

            $event->kind = EventKind::from($this->kind);
            $event->title = trim($this->title);
            $event->description = $this->description;
            $event->location = $this->location;
            $event->all_day = $this->all_day;
            $event->start_date = $startDateLocal;
            $event->end_date = $endDateLocal;
            $event->start_at = $startAtUtc;
            $event->end_at = $endAtUtc;
            $event->rrule = $rrule !== null && trim($rrule) !== '' ? trim($rrule) : null;
            $event->for_user_id = $this->for_user_id;
            $event->color = $this->color !== '' ? $this->color : '#4f46e5';
            $event->reminder_offsets = $this->reminder_offsets !== [] ? $this->reminder_offsets : null;
            $event->birth_year = $this->kind === EventKind::Birthday->value ? $this->birth_year : null;
            $event->save();

            app(OrganizerReminderSyncService::class)->syncEventReminders($event, $household, $user);

            return $event;
        });

        $this->eventId = $savedEvent->id;
        $this->redirect(route('calendar.index'), navigate: true);
    }

    public function deleteEvent(): void
    {
        if ($this->eventId === null) {
            return;
        }

        $household = app(HouseholdContext::class)->current();

        /** @var Event $event */
        $event = Event::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->eventId);

        app(OrganizerReminderSyncService::class)->cancelEventReminders($event, $household);
        $event->delete();

        $this->redirect(route('calendar.index'), navigate: true);
    }

    public function addException(): void
    {
        if ($this->eventId === null) {
            return;
        }

        $this->exceptionNewDate = $this->exceptionNewDate !== '' ? $this->exceptionNewDate : null;
        $this->exceptionOverrideTitle = $this->exceptionOverrideTitle !== null && trim($this->exceptionOverrideTitle) !== '' ? trim($this->exceptionOverrideTitle) : null;
        $this->exceptionStartTime = $this->exceptionStartTime !== '' ? $this->exceptionStartTime : null;
        $this->exceptionEndTime = $this->exceptionEndTime !== '' ? $this->exceptionEndTime : null;

        $rules = [
            'exceptionDate' => ['required', 'date'],
            'exceptionAction' => ['required', 'in:cancel,reschedule'],
            'exceptionNewDate' => [$this->exceptionAction === 'reschedule' ? 'required' : 'nullable', 'date'],
            'exceptionOverrideTitle' => ['nullable', 'string', 'max:150'],
            'exceptionStartTime' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'exceptionEndTime' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
        ];

        $this->validate($rules);

        $household = app(HouseholdContext::class)->current();
        /** @var Event $event */
        $event = Event::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->eventId);

        $isCancelled = $this->exceptionAction === 'cancel';
        $override = null;

        if (! $isCancelled) {
            $override = array_filter([
                'new_date' => $this->exceptionNewDate,
                'title' => $this->exceptionOverrideTitle,
                'start_time' => $this->exceptionStartTime,
                'end_time' => $this->exceptionEndTime,
            ], static fn (mixed $v): bool => $v !== null && $v !== '');
        }

        EventException::query()->updateOrCreate(
            [
                'event_id' => $event->id,
                'original_date' => $this->exceptionDate,
            ],
            [
                'is_cancelled' => $isCancelled,
                'override' => $override,
            ],
        );

        $this->exceptionOverrideTitle = null;
        $this->exceptionNewDate = null;
        $this->exceptionStartTime = null;
        $this->exceptionEndTime = null;
        $this->exceptionStatusMessage = $isCancelled
            ? 'Pengecualian pembatalan tanggal berhasil disimpan.'
            : 'Jadwal ulang tanggal khusus berhasil disimpan.';
    }

    public function removeException(string $exceptionId): void
    {
        if ($this->eventId === null) {
            return;
        }

        $household = app(HouseholdContext::class)->current();
        /** @var Event $event */
        $event = Event::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->eventId);

        $event->exceptions()->whereKey($exceptionId)->firstOrFail()->delete();
        $this->exceptionStatusMessage = 'Pengecualian tanggal telah dihapus.';
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->current();

        $members = HouseholdMember::query()
            ->with('user')
            ->where('household_id', $household->id)
            ->get();

        /** @var Collection<int, EventException> $exceptions */
        $exceptions = collect();
        $hasPersistedRecurrence = false;

        if ($this->eventId !== null) {
            $event = Event::query()
                ->where('household_id', $household->id)
                ->with(['exceptions' => fn ($q) => $q->orderBy('original_date')])
                ->find($this->eventId);

            if ($event !== null) {
                $exceptions = $event->exceptions;
                $hasPersistedRecurrence = $event->rrule !== null && $event->rrule !== '';
            }
        }

        return view('modules.organizer.calendar.event-form', [
            'members' => $members,
            'exceptions' => $exceptions,
            'hasPersistedRecurrence' => $hasPersistedRecurrence,
            'reminderOffsetOptions' => self::REMINDER_OFFSET_OPTIONS,
            'colorPresets' => self::COLOR_PRESETS,
        ])->layout('layouts.app', ['title' => $this->eventId !== null ? 'Detail & Edit Acara' : 'Tambah Acara Baru']);
    }
}
