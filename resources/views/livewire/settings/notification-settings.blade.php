<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="font-serif text-2xl font-bold tracking-tight sm:text-3xl">
            {{ __('Pengaturan Notifikasi') }}
        </h1>
        <p class="mt-1 text-sm text-[#637067] dark:text-[#b2beb2]">
            {{ __('Pilih saluran pemberitahuan, jam hening, dan waktu ringkasan harian keluarga Anda.') }}
        </p>
    </div>

    @include('livewire.settings.partials.navigation')

    @if ($feedbackMessage)
        <div class="rounded-2xl border border-[#28543e]/30 bg-[#28543e]/10 p-4 text-sm font-medium text-[#28543e] dark:text-[#bad6ae]" role="alert">
            {{ $feedbackMessage }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Saluran Notifikasi --}}
        <x-card :title="__('Saluran Notifikasi')">
            <div class="space-y-4">
                <div class="space-y-3"
                    x-data="{
                        supported: false,
                        subscribed: false,
                        permission: 'default',
                        busy: false,
                        statusText: '',
                        vapidKey: @js($vapidPublicKey),
                        deviceCount: {{ (int) $pushSubscriptionCount }},
                        async init() {
                            if (!window.fhPush) return;
                            const st = await window.fhPush.getStatus();
                            this.supported = st.supported;
                            this.subscribed = st.subscribed;
                            this.permission = st.permission;
                        },
                        async toggleDevicePush() {
                            if (!window.fhPush || this.busy) return;
                            this.busy = true;
                            this.statusText = '';
                            try {
                                if (this.subscribed) {
                                    const res = await window.fhPush.unsubscribe();
                                    this.subscribed = false;
                                    this.deviceCount = res.count ?? Math.max(0, this.deviceCount - 1);
                                    this.statusText = 'Notifikasi push dinonaktifkan untuk perangkat ini.';
                                } else {
                                    const res = await window.fhPush.subscribe(this.vapidKey);
                                    this.subscribed = true;
                                    this.permission = 'granted';
                                    this.deviceCount = res.count ?? (this.deviceCount + 1);
                                    this.statusText = 'Perangkat ini berhasil didaftarkan untuk notifikasi push.';
                                }
                            } catch (e) {
                                this.statusText = e?.message || 'Gagal mengatur notifikasi push.';
                            } finally {
                                this.busy = false;
                            }
                        }
                    }">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox"
                            wire:model="notify_push"
                            class="mt-1 size-4 rounded border-current/20 text-[#28543e] focus:ring-[#28543e]" />
                        <div class="space-y-0.5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-current">{{ __('Notifikasi Web Push') }}</span>
                                <span class="inline-flex items-center rounded-full bg-current/10 px-2 py-0.5 text-[11px] font-semibold text-[#637067] dark:text-[#b2beb2]"
                                    x-text="deviceCount + ' perangkat aktif'"></span>
                            </div>
                            <p class="text-xs text-[#637067] dark:text-[#b2beb2]">
                                {{ __('Menerima pemberitahuan langsung di HP Android atau browser saat pengingat & ringkasan jatuh tempo.') }}
                            </p>
                        </div>
                    </label>

                    @if ($vapidPublicKey !== '')
                        <div class="ml-7 flex flex-wrap items-center gap-2" x-show="supported" x-cloak>
                            <button type="button"
                                @click="toggleDevicePush()"
                                :disabled="busy || permission === 'denied'"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-current/20 px-3 py-1.5 text-xs font-semibold transition-colors hover:bg-current/5 disabled:opacity-50"
                                x-text="busy ? 'Memproses...' : (subscribed ? 'Nonaktifkan di Perangkat Ini' : 'Aktifkan di Perangkat Ini')">
                            </button>
                            <span x-show="permission === 'denied'" class="text-xs text-red-500">
                                {{ __('Izin notifikasi diblokir browser — aktifkan di Pengaturan Situs.') }}
                            </span>
                            <span x-show="statusText !== ''" class="text-xs text-[#28543e] dark:text-[#bad6ae]" x-text="statusText"></span>
                        </div>
                    @endif

                    @if ($subscriptions->isNotEmpty())
                        <div class="ml-7 mt-2 space-y-1.5 rounded-xl border border-current/10 p-3">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#637067] dark:text-[#b2beb2]">
                                {{ __('Perangkat Terdaftar') }}
                            </div>
                            @foreach ($subscriptions as $sub)
                                @php
                                    $host = parse_url((string) $sub->endpoint, PHP_URL_HOST) ?: 'Push Endpoint';
                                @endphp
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0 truncate">
                                        <span class="font-medium text-current">{{ $host }}</span>
                                        <span class="text-[#637067] dark:text-[#b2beb2]">
                                            &bull; {{ $sub->created_at?->timezone($timezone)->translatedFormat('d M Y H:i') }}
                                        </span>
                                    </div>
                                    <button type="button"
                                        wire:click="revokePushSubscription({{ $sub->id }})"
                                        wire:confirm="{{ __('Cabut notifikasi push untuk perangkat ini?') }}"
                                        class="shrink-0 text-xs font-semibold text-red-600 hover:underline dark:text-red-400">
                                        {{ __('Cabut') }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox"
                        wire:model="notify_email"
                        class="mt-1 size-4 rounded border-current/20 text-[#28543e] focus:ring-[#28543e]" />
                    <div class="space-y-0.5">
                        <span class="text-sm font-semibold text-current">{{ __('Notifikasi Email') }}</span>
                        <p class="text-xs text-[#637067] dark:text-[#b2beb2]">
                            {{ __('Menerima email untuk pengingat penting dan ringkasan aktivitas keluarga.') }}
                        </p>
                    </div>
                </label>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox"
                        wire:model="notify_telegram"
                        class="mt-1 size-4 rounded border-current/20 text-[#28543e] focus:ring-[#28543e]" />
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-current">{{ __('Notifikasi Telegram') }}</span>
                            @if ($isTelegramLinked)
                                <span class="inline-flex items-center rounded-full bg-[#28543e]/10 px-2 py-0.5 text-[11px] font-semibold text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                                    {{ __('Terhubung') }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-current/10 px-2 py-0.5 text-[11px] font-semibold text-[#637067] dark:text-[#b2beb2]">
                                    {{ __('Belum Terhubung') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-[#637067] dark:text-[#b2beb2]">
                            {{ __('Menerima Ringkasan Pagi (pengeluaran kemarin, progres budget, tagihan, tugas) dan pengingat langsung melalui Bot Telegram Family Hub.') }}
                        </p>
                    </div>
                </label>
            </div>
        </x-card>

        {{-- Jam Hening (Quiet Hours) --}}
        <x-card :title="__('Jam Hening (Quiet Hours)')">
            <label class="mb-4 flex items-center gap-3 cursor-pointer">
                <input type="checkbox"
                    wire:model.live="quiet_hours_enabled"
                    class="size-4 rounded border-current/20 text-[#28543e] focus:ring-[#28543e]" />
                <span class="text-sm font-semibold text-current">{{ __('Aktifkan Jam Hening') }}</span>
            </label>

            <p class="mb-4 text-xs leading-relaxed text-[#637067] dark:text-[#b2beb2]">
                {{ __('Selama jam hening, pengingat baru tidak akan mengganggu Anda dan secara otomatis dijadwalkan ulang ke akhir jam hening.') }}
            </p>

            @if ($quiet_hours_enabled)
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="quiet_hours_start" class="block text-xs font-semibold text-current/80">
                            {{ __('Mulai Jam Hening') }}
                        </label>
                        <input type="time"
                            id="quiet_hours_start"
                            wire:model.live="quiet_hours_start"
                            class="mt-1 w-full rounded-2xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-sm text-current dark:bg-[#151f1b]" />
                        @error('quiet_hours_start') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="quiet_hours_end" class="block text-xs font-semibold text-current/80">
                            {{ __('Selesai Jam Hening') }}
                        </label>
                        <input type="time"
                            id="quiet_hours_end"
                            wire:model.live="quiet_hours_end"
                            class="mt-1 w-full rounded-2xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-sm text-current dark:bg-[#151f1b]" />
                        @error('quiet_hours_end') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif
        </x-card>

        {{-- Ringkasan Harian --}}
        <x-card :title="__('Waktu Ringkasan Harian')">
            <div class="space-y-3">
                <div>
                    <label for="daily_digest_time" class="block text-xs font-semibold text-current/80">
                        {{ __('Jam Pengiriman Ringkasan Harian') }}
                    </label>
                    <input type="time"
                        id="daily_digest_time"
                        wire:model.live="daily_digest_time"
                        class="mt-1 w-full sm:w-48 rounded-2xl border border-current/15 bg-[#fffefa]/80 px-3 py-2 text-sm text-current dark:bg-[#151f1b]" />
                    @error('daily_digest_time') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                @if ($digestInQuietHours)
                    <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
                        {{ __('Perhatian: Jam ringkasan harian berada di dalam Jam Hening Anda (:start - :end), sehingga pengiriman dapat tertunda atau dilewati.', ['start' => $quiet_hours_start, 'end' => $quiet_hours_end]) }}
                    </div>
                @endif
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between pt-2">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                    wire:click="sendTestNotification"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl border border-current/20 px-4 py-2.5 text-sm font-semibold transition-colors hover:bg-current/5">
                    <x-heroicon-o-paper-airplane class="size-4" />
                    <span>{{ __('Kirim Notifikasi Uji') }}</span>
                </button>
                <button type="button"
                    wire:click="sendTestDigest"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl border border-current/20 px-4 py-2.5 text-sm font-semibold transition-colors hover:bg-current/5">
                    <x-heroicon-o-newspaper class="size-4" />
                    <span>{{ __('Kirim Ringkasan Uji Sekarang') }}</span>
                </button>
            </div>

            <button type="submit"
                class="inline-flex items-center justify-center rounded-2xl bg-[#28543e] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:opacity-90 dark:bg-[#bad6ae] dark:text-[#151f1b]">
                {{ __('Simpan Pengaturan') }}
            </button>
        </div>
    </form>
</div>
