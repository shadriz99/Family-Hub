<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire;

use App\Core\Models\HouseholdFinancePeriodSetting;
use App\Core\Support\HouseholdContext;
use App\Core\Support\HouseholdScope;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('Atur Periode Keuangan')]
class PeriodSetup extends Component
{
    #[Locked]
    public ?string $activeSettingId = null;

    public string $mode = 'edit_active'; // edit_active | start_new

    public string $start_date = '';

    public string $end_date = '';

    public ?string $previousStart = null;

    public ?string $previousEnd = null;

    public bool $isAlreadyActive = false;

    public function mount(): void
    {
        $household = app(HouseholdContext::class)->current();
        $this->isAlreadyActive = $household->hasActiveFinancePeriod();

        $expired = $household->latestExpiredFinancePeriod();
        if ($expired !== null) {
            $this->previousStart = $expired->effective_on->translatedFormat('d M Y');
            $this->previousEnd = $expired->ends_on?->translatedFormat('d M Y');
            $defaultStart = $expired->ends_on?->addDay() ?? CarbonImmutable::now($household->timezone)->startOfDay();
        } else {
            $defaultStart = CarbonImmutable::now($household->timezone)->startOfDay();
        }

        $active = $household->activeFinancePeriod();
        if ($active !== null) {
            $this->activeSettingId = $active->id;
            $this->mode = 'edit_active';
            $this->start_date = $active->effective_on->toDateString();
            $this->end_date = $active->ends_on?->toDateString() ?? $active->effective_on->addMonthNoOverflow()->subDay()->toDateString();
        } else {
            $this->activeSettingId = null;
            $this->mode = 'start_new';
            $this->start_date = $defaultStart->toDateString();
            $this->end_date = $defaultStart->addMonthNoOverflow()->subDay()->toDateString();
        }
    }

    public function switchMode(string $newMode): void
    {
        if (! in_array($newMode, ['edit_active', 'start_new'], true)) {
            return;
        }

        if ($newMode === 'edit_active' && $this->activeSettingId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->mode = $newMode;

        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->startOfDay();

        if ($newMode === 'edit_active') {
            $active = $household->activeFinancePeriod();
            if ($active !== null) {
                $this->start_date = $active->effective_on->toDateString();
                $this->end_date = $active->ends_on?->toDateString() ?? $active->effective_on->addMonthNoOverflow()->subDay()->toDateString();
            }
        } else {
            $this->start_date = $today->toDateString();
            $this->end_date = $today->addMonthNoOverflow()->subDay()->toDateString();
        }
    }

    public function applyPaydayPreset(int $day): void
    {
        $day = max(1, min(28, $day));
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->startOfDay();

        $start = $today->day >= $day
            ? $today->day($day)
            : $today->subMonthNoOverflow()->day($day);

        $end = $start->addMonthNoOverflow()->subDay();

        $this->resetErrorBag();
        $this->start_date = $start->toDateString();
        $this->end_date = $end->toDateString();
    }

    public function applyStartToday(): void
    {
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->startOfDay();

        $this->resetErrorBag();
        $this->start_date = $today->toDateString();
        $this->end_date = $today->addMonthNoOverflow()->subDay()->toDateString();
    }

    public function save(): void
    {
        $household = app(HouseholdContext::class)->current();
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $validated = $this->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.required' => __('Tanggal mulai periode wajib diisi.'),
            'end_date.required' => __('Tanggal selesai periode wajib diisi.'),
            'end_date.after_or_equal' => __('Tanggal selesai harus sama dengan atau setelah tanggal mulai.'),
        ]);

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $start = CarbonImmutable::parse($validated['start_date'], $tz)->startOfDay();
        $end = CarbonImmutable::parse($validated['end_date'], $tz)->startOfDay();
        $today = CarbonImmutable::now($tz)->startOfDay();

        if ($end < $today) {
            $this->addError('end_date', __('Tanggal selesai periode harus mencakup hari ini atau setelahnya agar menu Keuangan dapat dibuka.'));

            return;
        }

        if ($this->activeSettingId !== null && $this->mode === 'edit_active') {
            $overlapping = $household->financePeriodSettings()
                ->withoutGlobalScope(HouseholdScope::class)
                ->whereNotNull('ends_on')
                ->where('id', '!=', $this->activeSettingId)
                ->whereDate('effective_on', '<=', $end->toDateString())
                ->whereDate('ends_on', '>=', $start->toDateString())
                ->exists();

            if ($overlapping) {
                $this->addError('start_date', __('Rentang tanggal ini bertabrakan dengan periode keuangan lain yang sudah tercatat.'));

                return;
            }

            DB::transaction(function () use ($household, $user, $start, $end): void {
                $startDay = min(28, $start->day);

                /** @var HouseholdFinancePeriodSetting|null $active */
                $active = HouseholdFinancePeriodSetting::query()
                    ->withoutGlobalScope(HouseholdScope::class)
                    ->where('household_id', $household->getKey())
                    ->whereKey($this->activeSettingId)
                    ->first();

                if ($active !== null) {
                    $active->start_day = $startDay;
                    $active->effective_on = $start;
                    $active->ends_on = $end;
                    $active->save();
                } else {
                    $household->financePeriodSettings()->create([
                        'start_day' => $startDay,
                        'effective_on' => $start->toDateString(),
                        'ends_on' => $end->toDateString(),
                    ]);
                }

                $household->finance_period_start_day = $startDay;
                $household->save();

                activity()
                    ->performedOn($household)
                    ->causedBy($user)
                    ->withProperties([
                        'mode' => 'edit_active',
                        'start_date' => $start->toDateString(),
                        'end_date' => $end->toDateString(),
                    ])
                    ->log('fin.period.updated');
            });

            $this->redirectRoute('finance.index', navigate: false);

            return;
        }

        // Mode: start_new
        $active = $household->activeFinancePeriod();
        $willTrimActive = $active !== null
            && $active->ends_on !== null
            && $start > $active->effective_on
            && $start <= $active->ends_on;

        $overlapQuery = $household->financePeriodSettings()
            ->withoutGlobalScope(HouseholdScope::class)
            ->whereNotNull('ends_on')
            ->whereDate('effective_on', '!=', $start->toDateString())
            ->whereDate('effective_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString());

        if ($willTrimActive) {
            $overlapQuery->where('id', '!=', $active->id);
        }

        if ($overlapQuery->exists()) {
            $this->addError('start_date', __('Rentang tanggal ini bertabrakan dengan periode keuangan yang sudah tercatat.'));

            return;
        }

        DB::transaction(function () use ($household, $user, $start, $end, $active, $willTrimActive): void {
            if ($willTrimActive) {
                $active->ends_on = $start->subDay();
                $active->save();
            }

            $startDay = min(28, $start->day);

            $existing = HouseholdFinancePeriodSetting::query()
                ->withoutGlobalScope(HouseholdScope::class)
                ->where('household_id', $household->getKey())
                ->whereDate('effective_on', $start->toDateString())
                ->first();

            if ($existing !== null) {
                $existing->start_day = $startDay;
                $existing->ends_on = $end;
                $existing->save();
            } else {
                $household->financePeriodSettings()->create([
                    'start_day' => $startDay,
                    'effective_on' => $start->toDateString(),
                    'ends_on' => $end->toDateString(),
                ]);
            }

            $household->finance_period_start_day = $startDay;
            $household->save();

            activity()
                ->performedOn($household)
                ->causedBy($user)
                ->withProperties([
                    'mode' => 'start_new',
                    'trimmed_previous' => $willTrimActive,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ])
                ->log('fin.period.stated');
        });

        $this->redirectRoute('finance.index', navigate: false);
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->startOfDay();

        $history = $household->financePeriodSettings()
            ->withoutGlobalScope(HouseholdScope::class)
            ->reorder('effective_on', 'desc')
            ->limit(8)
            ->get();

        $active = $household->activeFinancePeriod();
        $activePeriodLabel = $active !== null
            ? $active->effective_on->translatedFormat('d M Y') . ' – ' . ($active->ends_on?->translatedFormat('d M Y') ?? 'seterusnya')
            : null;

        $durationDays = null;
        if ($this->start_date !== '' && $this->end_date !== '') {
            try {
                $s = CarbonImmutable::parse($this->start_date, $tz)->startOfDay();
                $e = CarbonImmutable::parse($this->end_date, $tz)->startOfDay();
                if ($e >= $s) {
                    $durationDays = (int) $s->diffInDays($e) + 1;
                }
            } catch (Throwable) {
                $durationDays = null;
            }
        }

        return view('modules.finance.period-setup', [
            'history' => $history,
            'activePeriodLabel' => $activePeriodLabel,
            'durationDays' => $durationDays,
            'today' => $today,
            'paydayPresets' => [22, 23, 24, 25, 26, 1],
        ]);
    }
}
