<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Core\Actions\InviteNewHousehold;
use App\Core\Enums\ReminderDeliveryStatus;
use App\Core\Models\Household;
use App\Core\Models\HouseholdInvitation;
use App\Core\Models\ReminderDelivery;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

final class AdminDashboard extends Component
{
    use WithPagination;

    public string $invite_email = '';

    public string $householdSearch = '';

    public string $householdTab = 'active';

    public string $userSearch = '';

    public ?string $feedbackMessage = null;

    public ?string $errorMessage = null;

    public ?string $latestInvitationLink = null;

    public function updatedHouseholdSearch(): void
    {
        $this->resetPage('householdsPage');
    }

    public function setHouseholdTab(string $tab): void
    {
        if (in_array($tab, ['active', 'trashed'], true)) {
            $this->householdTab = $tab;
            $this->resetPage('householdsPage');
        }
    }

    public function updatedUserSearch(): void
    {
        $this->resetPage('usersPage');
    }

    public function inviteNewHousehold(InviteNewHousehold $action): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        $this->validate([
            'invite_email' => ['required', 'string', 'email', 'max:255'],
        ]);

        try {
            $issued = $action->handle($admin, $this->invite_email);
            $this->latestInvitationLink = route('invitation.show', $issued->token);
            $this->invite_email = '';
            $this->feedbackMessage = __('Undangan household baru berhasil dikirim. Anda dapat langsung menyalin tautannya di bawah.');
            $this->errorMessage = null;
        } catch (ValidationException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = __('Gagal mengirim undangan. Silakan coba lagi.');
        }
    }

    public function revokeInvitation(string $invitationId): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        /** @var HouseholdInvitation $invitation */
        $invitation = HouseholdInvitation::whereNull('household_id')->findOrFail($invitationId);

        if ($invitation->accepted_at !== null) {
            $this->errorMessage = __('Undangan yang sudah diterima tidak dapat dibatalkan.');

            return;
        }

        $invitation->revoked_at = now()->toImmutable();
        $invitation->save();

        activity()
            ->causedBy($admin)
            ->withProperties(['invitation_id' => $invitation->getKey(), 'email' => $invitation->email])
            ->log('core.admin.new_household_invitation_revoked');

        $this->feedbackMessage = __('Undangan household berhasil dibatalkan.');
        $this->errorMessage = null;
    }

    public function restoreHousehold(string $householdId): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        /** @var Household $household */
        $household = Household::onlyTrashed()->findOrFail($householdId);
        $household->restore();

        activity()
            ->performedOn($household)
            ->causedBy($admin)
            ->log('core.admin.household_restored');

        $this->feedbackMessage = __('Household ":name" berhasil dipulihkan.', ['name' => $household->name]);
        $this->errorMessage = null;
    }

    public function purgeHousehold(string $householdId): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        /** @var Household $household */
        $household = Household::onlyTrashed()->findOrFail($householdId);
        $name = $household->name;

        // Mark deleted_at > 30 days ago and trigger the standardized purge command
        $household->deleted_at = now()->subDays(31);
        $household->save();

        Artisan::call('households:purge-deleted');

        $this->feedbackMessage = __('Household ":name" telah dihapus permanen.', ['name' => $name]);
        $this->errorMessage = null;
    }

    public function sendTestEmail(): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        $recipient = (string) (config('backup.notifications.mail.to') ?: $admin->email);

        try {
            Mail::raw(
                'Ini adalah email uji operasional dari Panel Admin Family Hub pada ' . now('Asia/Jakarta')->toDateTimeString() . ' WIB.',
                static function ($message) use ($recipient): void {
                    $message->to($recipient)->subject('[Family Hub] Email Uji Operasional');
                }
            );

            $this->feedbackMessage = __('Email uji berhasil dikirim ke :email.', ['email' => $recipient]);
            $this->errorMessage = null;
        } catch (\Throwable $e) {
            report($e);
            $this->errorMessage = __('Gagal mengirim email uji. Periksa konfigurasi SMTP dan log server.');
        }
    }

    public function toggleUserStatus(string $userId): void
    {
        /** @var User|null $admin */
        $admin = Auth::user();

        if ($admin === null || ! $admin->is_system_admin) {
            abort(403);
        }

        if ($admin->getKey() === $userId) {
            $this->errorMessage = __('Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        /** @var User $target */
        $target = User::findOrFail($userId);

        if ($target->is_system_admin) {
            $this->errorMessage = __('Tidak dapat menonaktifkan sesama administrator.');

            return;
        }

        if ($target->isDisabled()) {
            $target->disabled_at = null;
            $target->save();

            activity()
                ->performedOn($target)
                ->causedBy($admin)
                ->log('core.admin.user_enabled');

            $this->feedbackMessage = __('Pengguna berhasil diaktifkan kembali.');
        } else {
            $target->disabled_at = now();
            $target->setRememberToken(Str::random(60));
            $target->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
            }

            activity()
                ->performedOn($target)
                ->causedBy($admin)
                ->log('core.admin.user_disabled');

            $this->feedbackMessage = __('Pengguna berhasil dinonaktifkan.');
        }

        $this->errorMessage = null;
    }

    /**
     * @return array{
     *     failed_jobs: int,
     *     pending_reminders: int,
     *     failed_reminders: int,
     *     latest_backup_at: string|null,
     *     latest_backup_size: string|null,
     *     trashed_households: int
     * }
     */
    private function getHealthStats(): array
    {
        $failedJobs = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->count()
            : 0;

        $pendingReminders = Schema::hasTable('reminder_deliveries')
            ? (int) ReminderDelivery::withoutGlobalScopes()->where('status', ReminderDeliveryStatus::Pending)->count()
            : 0;

        $failedReminders = Schema::hasTable('reminder_deliveries')
            ? (int) ReminderDelivery::withoutGlobalScopes()->where('status', ReminderDeliveryStatus::Failed)->count()
            : 0;

        $latestBackupAt = null;
        $latestBackupSize = null;
        try {
            $backupName = (string) config('backup.backup.name', 'Family Hub');
            $disk = Storage::disk('local');
            if ($disk->exists($backupName)) {
                $zips = array_values(array_filter(
                    $disk->files($backupName),
                    static fn (string $f): bool => str_ends_with(strtolower($f), '.zip')
                ));
                if ($zips !== []) {
                    usort($zips, static fn (string $a, string $b): int => $disk->lastModified($b) <=> $disk->lastModified($a));
                    $newest = $zips[0];
                    $latestBackupAt = CarbonImmutable::createFromTimestamp($disk->lastModified($newest), 'Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB';
                    $bytes = $disk->size($newest);
                    $latestBackupSize = $bytes >= 1048576
                        ? number_format($bytes / 1048576, 2) . ' MB'
                        : number_format($bytes / 1024, 1) . ' KB';
                }
            }
        } catch (\Throwable) {
            // Ignore backup disk read failure
        }

        return [
            'failed_jobs' => $failedJobs,
            'pending_reminders' => $pendingReminders,
            'failed_reminders' => $failedReminders,
            'latest_backup_at' => $latestBackupAt,
            'latest_backup_size' => $latestBackupSize,
            'trashed_households' => Household::onlyTrashed()->count(),
        ];
    }

    public function render(): View
    {
        $householdsQuery = $this->householdTab === 'trashed'
            ? Household::onlyTrashed()->withCount('members')->latest('deleted_at')
            : Household::query()->withCount('members')->latest();

        if (trim($this->householdSearch) !== '') {
            $householdsQuery->where('name', 'like', '%' . trim($this->householdSearch) . '%');
        }

        $households = $householdsQuery->paginate(15, ['*'], 'householdsPage');

        $usersQuery = User::query()->latest();
        if (trim($this->userSearch) !== '') {
            $term = '%' . trim($this->userSearch) . '%';
            $usersQuery->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)->orWhere('email', 'like', $term);
            });
        }
        $users = $usersQuery->paginate(15, ['*'], 'usersPage');

        /** @var Collection<int, HouseholdInvitation> $pendingInvitations */
        $pendingInvitations = HouseholdInvitation::whereNull('household_id')
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return view('livewire.admin.admin-dashboard', [
            'households' => $households,
            'users' => $users,
            'pendingInvitations' => $pendingInvitations,
            'health' => $this->getHealthStats(),
        ])->layout('layouts.admin', ['title' => __('Panel Administrator')]);
    }
}
