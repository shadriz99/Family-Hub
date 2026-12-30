<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Core\Services\TwoFactorAuthService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

final class ProfileSettings extends Component
{
    public string $name = '';

    public string $email = '';

    public string $locale = 'id';

    public string $profile_current_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $profileMessage = null;

    public ?string $passwordMessage = null;

    public ?string $telegramLinkCode = null;

    public bool $isTelegramLinked = false;

    public ?string $telegramUsername = null;

    public ?string $telegramDefaultAccountId = null;

    /** @var array<int, array{id: string, name: string}> */
    public array $availableAccounts = [];

    public ?string $telegramMessage = null;

    public string $botUsername = 'FamilyHubBot';

    public bool $twoFactorEnabled = false;

    public bool $totpConfigured = false;

    public string $twoFactorMethod = 'email';

    public int $remainingRecoveryCodesCount = 0;

    public ?string $totpSetupSecret = null;

    public ?string $totpQrSvg = null;

    public string $totpConfirmCode = '';

    /** @var list<string> */
    public array $plainRecoveryCodes = [];

    public bool $showRecoveryCodesModal = false;

    public string $twoFactorPasswordConfirm = '';

    public ?string $twoFactorMessage = null;

    public string $sessionsPasswordConfirm = '';

    public ?string $sessionsMessage = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->locale = in_array($user->locale, ['id', 'en'], true) ? $user->locale : 'id';
            $this->syncTwoFactorState($user);
            $this->loadTelegramStatus();
        }
    }

    private function syncTwoFactorState(User $user): void
    {
        $this->twoFactorEnabled = $user->hasTwoFactorEnabled();
        $this->totpConfigured = $user->hasTotpConfigured();
        $this->twoFactorMethod = $user->activeTwoFactorMethod();
        $this->remainingRecoveryCodesCount = is_array($user->two_factor_recovery_codes)
            ? count($user->two_factor_recovery_codes)
            : 0;
    }

    public function loadTelegramStatus(): void
    {
        $user = Auth::user();
        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        if ($user === null || $household === null) {
            return;
        }

        $this->botUsername = (string) config('telegram.bot_username', 'FamilyHubBot');

        $this->availableAccounts = \App\Modules\Finance\Models\Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get()
            ->map(static fn ($a): array => ['id' => (string) $a->id, 'name' => (string) $a->name])
            ->all();

        $link = \App\Modules\Finance\Models\TelegramLink::query()
            ->where('household_id', $household->id)
            ->where('user_id', $user->id)
            ->first();

        if ($link !== null && $link->isLinked()) {
            $this->isTelegramLinked = true;
            $this->telegramUsername = $link->telegram_username;
            $this->telegramDefaultAccountId = $link->default_account_id;
            $this->telegramLinkCode = null;
        } elseif ($link !== null && $link->link_code && $link->link_code_expires_at && $link->link_code_expires_at->isFuture()) {
            $this->isTelegramLinked = false;
            $this->telegramDefaultAccountId = null;
            $this->telegramLinkCode = $link->link_code;
        } else {
            $this->isTelegramLinked = false;
            $this->telegramDefaultAccountId = null;
            $this->telegramLinkCode = null;
        }
    }

    public function updateTelegramDefaultAccount(): void
    {
        $user = Auth::user();
        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        if ($user === null || $household === null) {
            return;
        }

        $accountId = $this->telegramDefaultAccountId !== '' ? $this->telegramDefaultAccountId : null;
        if ($accountId !== null) {
            $exists = \App\Modules\Finance\Models\Account::query()
                ->where('household_id', $household->id)
                ->where('id', $accountId)
                ->whereNull('archived_at')
                ->exists();
            if (! $exists) {
                $accountId = null;
            }
        }

        \App\Modules\Finance\Models\TelegramLink::query()
            ->where('household_id', $household->id)
            ->where('user_id', $user->id)
            ->update(['default_account_id' => $accountId]);

        $this->telegramDefaultAccountId = $accountId;
        $this->telegramMessage = __('Akun default Telegram berhasil diperbarui.');
    }

    public function generateTelegramCode(): void
    {
        $user = Auth::user();
        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        if ($user === null || $household === null) {
            return;
        }

        $link = \App\Modules\Finance\Models\TelegramLink::firstOrCreate(
            ['household_id' => $household->id, 'user_id' => $user->id],
            ['telegram_chat_id' => null]
        );

        $this->telegramLinkCode = $link->generateLinkCode();
        $this->telegramMessage = __('Kode tautan baru telah dibuat (berlaku 15 menit).');
    }

    public function disconnectTelegram(): void
    {
        $user = Auth::user();
        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        if ($user === null || $household === null) {
            return;
        }

        \App\Modules\Finance\Models\TelegramLink::query()
            ->where('household_id', $household->id)
            ->where('user_id', $user->id)
            ->update([
                'telegram_chat_id' => null,
                'telegram_username' => null,
                'default_account_id' => null,
                'link_code' => null,
                'link_code_expires_at' => null,
                'pending_draft' => null,
                'pending_draft_id' => null,
                'pending_draft_chat_id' => null,
                'pending_draft_expires_at' => null,
            ]);

        $this->isTelegramLinked = false;
        $this->telegramUsername = null;
        $this->telegramDefaultAccountId = null;
        $this->telegramLinkCode = null;
        $this->telegramMessage = __('Sambungan Telegram berhasil diputuskan.');
    }

    public function updateProfile(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $this->email = mb_strtolower(trim($this->email));
        $emailChanged = $this->email !== mb_strtolower(trim($user->email));

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'locale' => ['required', Rule::in(['id', 'en'])],
        ];

        if ($emailChanged) {
            $rules['profile_current_password'] = ['required', 'string', 'current_password'];
        }

        $this->validate($rules);

        $user->name = trim($this->name);
        $user->email = $this->email;
        $user->locale = $this->locale;
        $user->save();
        app()->setLocale($this->locale);
        $this->reset('profile_current_password');

        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties([
                'household_id' => $household?->getKey(),
                'name' => $user->name,
                'email' => $user->email,
            ])
            ->log('core.profile.updated');

        $this->profileMessage = __('Informasi profil berhasil diperbarui.');
    }

    public function updatePassword(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = Hash::make($this->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->reset(['current_password', 'password', 'password_confirmation']);

        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->withProperties(['household_id' => $household?->getKey()])
            ->log('core.profile.password_changed');

        $this->passwordMessage = __('Kata sandi berhasil diperbarui.');
    }

    public function enableTwoFactor(TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->validate([
            'twoFactorPasswordConfirm' => ['required', 'string', 'current_password'],
        ]);

        $this->plainRecoveryCodes = $twoFactorService->enableTwoFactor($user);
        $this->syncTwoFactorState($user->fresh() ?? $user);
        $this->showRecoveryCodesModal = true;
        $this->reset('twoFactorPasswordConfirm');
        $this->twoFactorMessage = __('Autentikasi dua faktor berhasil diaktifkan. Simpan kode pemulihan berikut di tempat yang aman.');
    }

    public function startTotpSetup(TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->validate([
            'twoFactorPasswordConfirm' => ['required', 'string', 'current_password'],
        ]);

        $setup = $twoFactorService->beginTotpSetup($user);
        $this->totpSetupSecret = $setup['secret'];
        $this->totpQrSvg = $setup['qr_svg'];
        $this->totpConfirmCode = '';
        $this->reset('twoFactorPasswordConfirm');
        $this->twoFactorMessage = __('Pindai kode QR di aplikasi Authenticator Anda, lalu masukkan kode 6 digit untuk konfirmasi.');
    }

    public function cancelTotpSetup(): void
    {
        $this->totpSetupSecret = null;
        $this->totpQrSvg = null;
        $this->totpConfirmCode = '';
    }

    public function confirmTotpSetup(TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->validate([
            'totpConfirmCode' => ['required', 'string', 'min:6', 'max:10'],
        ]);

        $newRecoveryCodes = $twoFactorService->confirmTotpSetup($user, $this->totpConfirmCode);
        if ($newRecoveryCodes === null) {
            $this->addError('totpConfirmCode', __('Kode Authenticator tidak valid. Pastikan waktu perangkat sinkron dan coba lagi.'));

            return;
        }

        $this->totpSetupSecret = null;
        $this->totpQrSvg = null;
        $this->totpConfirmCode = '';
        $this->syncTwoFactorState($user->fresh() ?? $user);

        if ($newRecoveryCodes !== []) {
            $this->plainRecoveryCodes = $newRecoveryCodes;
            $this->showRecoveryCodesModal = true;
        }

        $this->twoFactorMessage = __('Authenticator App (TOTP) berhasil diaktifkan sebagai metode 2FA utama Anda.');
    }

    public function switchTwoFactorMethod(string $method, TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        if ($twoFactorService->switchTwoFactorMethod($user, $method)) {
            $this->syncTwoFactorState($user->fresh() ?? $user);
            $this->twoFactorMessage = $method === 'totp'
                ? __('Metode 2FA diubah ke Authenticator App (TOTP).')
                : __('Metode 2FA diubah ke Email OTP.');
        }
    }

    public function regenerateRecoveryCodes(TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            return;
        }

        $this->validate([
            'twoFactorPasswordConfirm' => ['required', 'string', 'current_password'],
        ]);

        $this->plainRecoveryCodes = $twoFactorService->regenerateRecoveryCodes($user);
        $this->syncTwoFactorState($user->fresh() ?? $user);
        $this->showRecoveryCodesModal = true;
        $this->reset('twoFactorPasswordConfirm');
        $this->twoFactorMessage = __('8 kode pemulihan baru telah dibuat. Kode lama sudah tidak berlaku.');
    }

    public function disableTwoFactor(TwoFactorAuthService $twoFactorService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->validate([
            'twoFactorPasswordConfirm' => ['required', 'string', 'current_password'],
        ]);

        $twoFactorService->disableTwoFactor($user);
        $this->syncTwoFactorState($user->fresh() ?? $user);
        $this->totpSetupSecret = null;
        $this->totpQrSvg = null;
        $this->totpConfirmCode = '';
        $this->plainRecoveryCodes = [];
        $this->showRecoveryCodesModal = false;
        $this->reset('twoFactorPasswordConfirm');
        $this->twoFactorMessage = __('Autentikasi dua faktor berhasil dinonaktifkan.');
    }

    public function logoutOtherSessions(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $this->validate([
            'sessionsPasswordConfirm' => ['required', 'string', 'current_password'],
        ]);

        $currentSessionId = session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->reset('sessionsPasswordConfirm');
        $this->sessionsMessage = __('Berhasil mengeluarkan semua perangkat lain.');
    }

    public function closeRecoveryModal(): void
    {
        $this->showRecoveryCodesModal = false;
        $this->plainRecoveryCodes = [];
    }

    /**
     * @return list<array{id: string, ip: string, agent: string, last_active: string, is_current: bool}>
     */
    private function getActiveSessions(?User $user, string $timezone): array
    {
        if ($user === null || ! Schema::hasTable('sessions')) {
            return [];
        }

        $currentId = session()->getId();

        return DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $row) use ($currentId, $timezone): array {
                $ua = (string) ($row->user_agent ?? '');
                $device = $this->summarizeUserAgent($ua);

                return [
                    'id' => (string) $row->id,
                    'ip' => (string) ($row->ip_address ?? '-'),
                    'agent' => $device,
                    'last_active' => CarbonImmutable::createFromTimestamp((int) $row->last_activity, $timezone)
                        ->translatedFormat('d M Y H:i'),
                    'is_current' => (string) $row->id === $currentId,
                ];
            })
            ->values()
            ->all();
    }

    private function summarizeUserAgent(string $ua): string
    {
        if ($ua === '') {
            return __('Perangkat Tidak Dikenal');
        }

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS Lainnya',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        return "{$browser} ({$os})";
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $household = app(\App\Core\Support\HouseholdContext::class)->currentOrNull();
        $timezone = $household?->timezone ?: 'Asia/Jakarta';

        return view('livewire.settings.profile-settings', [
            'activeSessions' => $this->getActiveSessions($user, $timezone),
        ])->layout('components.app-layout', ['title' => __('Profil & Keamanan')]);
    }
}
