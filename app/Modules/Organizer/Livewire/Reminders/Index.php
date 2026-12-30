<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Reminders;

use App\Core\Enums\ReminderDeliveryStatus;
use App\Core\Models\ReminderDelivery;
use App\Core\Services\ReminderService;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Index extends Component
{
    #[Url]
    public string $tab = 'pending'; // pending, history

    // Quick manual reminder modal
    public bool $showCreateModal = false;
    public string $quickTitle = '';
    public string $quickDate = '';
    public string $quickTime = '09:00';
    public ?string $quickNote = null;
    public string $quickTarget = 'self'; // self, household

    public ?string $statusMessage = null;

    public function mount(): void
    {
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);
        $this->quickDate = $now->toDateString();
        $this->quickTime = $now->addHour()->format('H:00');
    }

    public function openCreateModal(): void
    {
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);

        if ($this->quickDate === '') {
            $this->quickDate = $now->toDateString();
        }
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetErrorBag(['quickTitle', 'quickDate', 'quickTime', 'quickNote', 'quickTarget']);
    }

    public function createQuickReminder(): void
    {
        $this->quickNote = $this->quickNote !== null && trim($this->quickNote) !== '' ? trim($this->quickNote) : null;

        $this->validate([
            'quickTitle' => ['required', 'string', 'max:150'],
            'quickDate' => ['required', 'date'],
            'quickTime' => ['required', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'quickNote' => ['nullable', 'string', 'max:500'],
            'quickTarget' => ['required', 'in:self,household'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        $remindAtUtc = CarbonImmutable::parse("{$this->quickDate} {$this->quickTime}", $tz)
            ->setTimezone('UTC');

        $key = 'manual_' . strtolower((string) Str::ulid());

        app(ReminderService::class)->schedule(
            household: $household,
            remindable: $household,
            key: $key,
            payload: [
                'title' => trim($this->quickTitle),
                'body' => $this->quickNote,
                'url' => '/organizer/reminders',
                'remind_at' => $remindAtUtc,
                'recipient_user_id' => $this->quickTarget === 'household' ? null : $user->id,
            ],
            actor: $user,
        );

        $this->quickTitle = '';
        $this->quickNote = null;
        $this->quickTarget = 'self';
        $this->showCreateModal = false;
        $this->tab = 'pending';
        $this->statusMessage = 'Pengingat cepat berhasil dijadwalkan.';
    }

    public function snoozeOneHour(string $deliveryId): void
    {
        $delivery = $this->findPendingDelivery($deliveryId);
        $delivery->remind_at = $delivery->remind_at->addHour();
        $delivery->save();
    }

    public function snoozeTomorrowMorning(string $deliveryId): void
    {
        $delivery = $this->findPendingDelivery($deliveryId);
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $delivery->remind_at = CarbonImmutable::now($tz)
            ->addDay()
            ->setTime(8, 0, 0)
            ->utc();
        $delivery->save();
    }

    public function cancelDelivery(string $deliveryId): void
    {
        $delivery = $this->findPendingDelivery($deliveryId);
        $delivery->status = ReminderDeliveryStatus::Cancelled;
        $delivery->save();
    }

    private function findPendingDelivery(string $deliveryId): ReminderDelivery
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();

        /** @var ReminderDelivery $delivery */
        $delivery = ReminderDelivery::query()
            ->where('household_id', $household->id)
            ->where('recipient_user_id', $user->id)
            ->where('status', ReminderDeliveryStatus::Pending)
            ->findOrFail($deliveryId);

        return $delivery;
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        $baseQuery = ReminderDelivery::query()
            ->with('reminder')
            ->where('household_id', $household->id)
            ->where('recipient_user_id', $user->id);

        if ($this->tab === 'history') {
            $deliveries = (clone $baseQuery)
                ->whereIn('status', [
                    ReminderDeliveryStatus::Sent,
                    ReminderDeliveryStatus::Cancelled,
                    ReminderDeliveryStatus::Failed,
                ])
                ->orderByDesc('updated_at')
                ->limit(50)
                ->get();
        } else {
            $deliveries = (clone $baseQuery)
                ->where('status', ReminderDeliveryStatus::Pending)
                ->orderBy('remind_at')
                ->limit(100)
                ->get();
        }

        $pendingCount = ReminderDelivery::query()
            ->where('household_id', $household->id)
            ->where('recipient_user_id', $user->id)
            ->where('status', ReminderDeliveryStatus::Pending)
            ->count();

        return view('modules.organizer.reminders.index', [
            'deliveries' => $deliveries,
            'pendingCount' => $pendingCount,
            'timezone' => $tz,
        ])->layout('layouts.app', ['title' => 'Pusat Pengingat']);
    }
}
