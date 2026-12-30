<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Core\Notifications\TestNotification;
use App\Core\Services\DailyDigestService;
use App\Core\Services\QuietHoursCalculator;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Models\TelegramLink;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

final class NotificationSettings extends Component
{
    public bool $notify_push = true;

    public bool $notify_email = true;

    public bool $notify_telegram = true;

    public bool $isTelegramLinked = false;

    public string $vapidPublicKey = '';

    public int $pushSubscriptionCount = 0;

    public bool $quiet_hours_enabled = true;

    public string $quiet_hours_start = '21:00';

    public string $quiet_hours_end = '06:00';

    public string $daily_digest_time = '06:00';

    public ?string $feedbackMessage = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            $this->notify_push = (bool) $user->notify_push;
            $this->notify_email = (bool) $user->notify_email;
            $this->notify_telegram = (bool) $user->notify_telegram;
            $this->isTelegramLinked = TelegramLink::query()
                ->where('user_id', $user->id)
                ->whereNotNull('telegram_chat_id')
                ->exists();
            $this->vapidPublicKey = (string) config('webpush.vapid.public_key', '');
            $this->pushSubscriptionCount = $user->pushSubscriptions()->count();
            $this->quiet_hours_enabled = $user->quiet_hours_start !== null && $user->quiet_hours_end !== null;
            $this->quiet_hours_start = $this->formatTime($user->quiet_hours_start, '21:00');
            $this->quiet_hours_end = $this->formatTime($user->quiet_hours_end, '06:00');
            $this->daily_digest_time = $this->formatTime($user->daily_digest_time, '06:00');
        }
    }

    public function getDigestInQuietHoursProperty(): bool
    {
        if (! $this->quiet_hours_enabled) {
            return false;
        }

        if (! preg_match('/^\d{2}:\d{2}$/', $this->daily_digest_time)
            || ! preg_match('/^\d{2}:\d{2}$/', $this->quiet_hours_start)
            || ! preg_match('/^\d{2}:\d{2}$/', $this->quiet_hours_end)) {
            return false;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        $tz = $household?->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::now($tz)->format('Y-m-d');
        $digestInstant = CarbonImmutable::parse("{$today} {$this->daily_digest_time}:00", $tz);

        $calculator = app(QuietHoursCalculator::class);
        $effective = $calculator->calculateEffectiveTime(
            $digestInstant->utc(),
            $this->quiet_hours_start . ':00',
            $this->quiet_hours_end . ':00',
            $tz
        );

        return ! $effective->equalTo($digestInstant->utc());
    }

    public function save(): void
    {
        $rules = [
            'notify_push' => ['boolean'],
            'notify_email' => ['boolean'],
            'notify_telegram' => ['boolean'],
            'quiet_hours_enabled' => ['boolean'],
            'daily_digest_time' => ['required', 'date_format:H:i'],
        ];

        if ($this->quiet_hours_enabled) {
            $rules['quiet_hours_start'] = ['required', 'date_format:H:i'];
            $rules['quiet_hours_end'] = ['required', 'date_format:H:i'];
        }

        $this->validate($rules);

        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            $user->notify_push = $this->notify_push;
            $user->notify_email = $this->notify_email;
            $user->notify_telegram = $this->notify_telegram;
            $user->quiet_hours_start = $this->quiet_hours_enabled ? $this->quiet_hours_start . ':00' : null;
            $user->quiet_hours_end = $this->quiet_hours_enabled ? $this->quiet_hours_end . ':00' : null;
            $user->daily_digest_time = $this->daily_digest_time . ':00';
            $user->save();

            $this->feedbackMessage = __('Pengaturan notifikasi berhasil disimpan.');
        }
    }

    public function sendTestNotification(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            $user->notify(new TestNotification());
            $this->feedbackMessage = __('Notifikasi uji berhasil dikirim ke saluran aktif Anda.');
        }
    }

    public function sendTestDigest(DailyDigestService $digestService, HouseholdContext $context): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $household = $context->currentOrNull();

        if ($user === null || $household === null) {
            return;
        }

        $sent = $digestService->sendToUser($household, $user, null, true);

        $this->feedbackMessage = $sent
            ? __('Ringkasan harian uji berhasil dikirim ke saluran aktif Anda.')
            : __('Belum ada item aktivitas (tagihan, tugas, pengeluaran kemarin, atau progres budget) untuk diringkas hari ini.');
    }

    public function revokePushSubscription(int $subscriptionId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $user->pushSubscriptions()->whereKey($subscriptionId)->delete();
        $this->pushSubscriptionCount = $user->pushSubscriptions()->count();
        $this->feedbackMessage = __('Perangkat Web Push berhasil dicabut.');
    }

    private function formatTime(?string $time, string $default): string
    {
        if ($time === null || trim($time) === '') {
            return $default;
        }

        $parts = explode(':', $time);

        return sprintf('%02d:%02d', (int) $parts[0], (int) ($parts[1] ?? 0));
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $household = app(HouseholdContext::class)->currentOrNull();
        $timezone = $household?->timezone ?: 'Asia/Jakarta';

        $subscriptions = $user !== null
            ? $user->pushSubscriptions()->latest()->get()
            : collect();

        $this->pushSubscriptionCount = $subscriptions->count();

        return view('livewire.settings.notification-settings', [
            'subscriptions' => $subscriptions,
            'timezone' => $timezone,
            'digestInQuietHours' => $this->getDigestInQuietHoursProperty(),
        ])->layout('components.app-layout', ['title' => __('Pengaturan Notifikasi')]);
    }
}
