<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="font-serif text-2xl font-bold tracking-tight sm:text-3xl">
            {{ __('Log Aktivitas') }}
        </h1>
        <p class="mt-1 text-sm text-[#637067] dark:text-[#b2beb2]">
            {{ __('Catatan riwayat perubahan penting dan peristiwa pada rumah tangga Anda.') }}
        </p>
    </div>

    @include('livewire.settings.partials.navigation')

    <x-card :title="__('Riwayat Aktivitas Terakhir')">
        <div class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <input type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Cari aktivitas...') }}"
                class="rounded-xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-xs text-current dark:bg-[#151f1b]" />

            <select wire:model.live="logNameFilter"
                class="rounded-xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-xs text-current dark:bg-[#151f1b]">
                <option value="">{{ __('Semua Modul') }}</option>
                <option value="default">{{ __('Inti / Umum') }}</option>
                <option value="core">{{ __('Core') }}</option>
                <option value="finance">{{ __('Keuangan') }}</option>
                <option value="organizer">{{ __('Organizer') }}</option>
                <option value="asset">{{ __('Aset') }}</option>
            </select>

            <select wire:model.live="actorFilter"
                class="rounded-xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-xs text-current dark:bg-[#151f1b]">
                <option value="">{{ __('Semua Aktor') }}</option>
                <option value="system">{{ __('Sistem') }}</option>
                @foreach ($members as $member)
                    @if ($member->user)
                        <option value="{{ $member->user->getKey() }}">{{ $member->user->name }}</option>
                    @endif
                @endforeach
            </select>
        </div>

        @if ($activities->isEmpty())
            <div class="py-8 text-center text-sm text-[#637067] dark:text-[#b2beb2]">
                <x-heroicon-o-clock class="mx-auto size-8 text-current/30 mb-2" />
                <p>{{ __('Belum ada riwayat aktivitas tercatat.') }}</p>
            </div>
        @else
            <div class="divide-y divide-current/10">
                @foreach ($activities as $activity)
                    @php
                        $causerName = $activity->causer ? $activity->causer->name : __('Sistem');
                        $description = match ($activity->description) {
                            'core.household.created' => __('Membuat ruang keluarga bersama'),
                            'core.household.updated' => __('Memperbarui data dan pengaturan keluarga'),
                            'core.household.deleted' => __('Menghapus sementara ruang keluarga'),
                            'core.household.exported' => __('Mengekspor arsip data keluarga'),
                            'core.household.partner_invited' => __('Mengirim undangan anggota untuk pasangan'),
                            'core.household.partner_joined' => __('Pasangan bergabung ke keluarga'),
                            'core.household.partner_removed' => __('Mengeluarkan anggota dari keluarga'),
                            'core.household.member_left' => __('Meninggalkan keluarga bersama'),
                            'core.household.ownership_transferred' => __('Mengalihkan kepemilikan keluarga'),
                            'core.household.invitation_revoked' => __('Membatalkan tautan undangan pasangan'),
                            'core.profile.updated' => __('Memperbarui informasi profil'),
                            'core.profile.password_changed' => __('Mengubah kata sandi akun'),
                            'core.auth.2fa_enabled' => __('Mengaktifkan autentikasi dua faktor (2FA)'),
                            'core.auth.2fa_disabled' => __('Menonaktifkan autentikasi dua faktor (2FA)'),
                            'finance.transaction.created' => __('Mencatat transaksi keuangan'),
                            'finance.transaction.updated' => __('Memperbarui transaksi keuangan'),
                            'finance.transaction.deleted' => __('Menghapus transaksi keuangan'),
                            'organizer.task.completed' => __('Menyelesaikan tugas keluarga'),
                            'asset.service.recorded' => __('Mencatat servis aset'),
                            default => $activity->description,
                        };
                    @endphp

                    <div class="flex items-start justify-between py-3 gap-3">
                        <div class="space-y-0.5 min-w-0">
                            <div class="text-sm font-semibold text-current">
                                {{ $description }}
                            </div>
                            <div class="text-xs text-[#637067] dark:text-[#b2beb2] flex flex-wrap items-center gap-1.5">
                                <span class="font-medium text-current/80">{{ $causerName }}</span>
                                <span>&bull;</span>
                                <span>{{ $activity->created_at?->timezone($timezone ?? 'Asia/Jakarta')->diffForHumans() }}</span>
                                <span class="hidden sm:inline">({{ $activity->created_at?->timezone($timezone ?? 'Asia/Jakarta')->translatedFormat('d M Y H:i') }})</span>
                            </div>
                        </div>

                        <span class="shrink-0 inline-flex items-center rounded-lg bg-current/5 px-2 py-0.5 text-[11px] font-medium text-current/70">
                            {{ $activity->log_name ?? 'core' }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $activities->links() }}
            </div>
        @endif
    </x-card>
</div>
