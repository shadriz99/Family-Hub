<div class="space-y-6 max-w-4xl mx-auto pb-16">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">Pusat Pengingat</h1>
            <p class="text-sm text-[#637067] dark:text-[#b2beb2]">Kelola pengingat terjadwal, tunda notifikasi, atau buat pengingat cepat untuk keluarga.</p>
        </div>
        <button
            type="button"
            wire:click="openCreateModal"
            class="inline-flex min-h-[44px] items-center gap-2 px-4 py-2 bg-[#28543e] hover:opacity-90 text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-sm font-semibold rounded-xl shadow-sm transition self-start sm:self-auto"
        >
            <x-heroicon-o-plus class="size-4" />
            Buat Pengingat Cepat
        </button>
    </div>

    @if ($statusMessage)
        <div class="flex items-center justify-between p-3.5 bg-[#28543e]/10 dark:bg-[#bad6ae]/15 border border-[#28543e]/30 dark:border-[#bad6ae]/30 rounded-xl text-[#28543e] dark:text-[#bad6ae] text-sm">
            <span>{{ $statusMessage }}</span>
            <button type="button" wire:click="$set('statusMessage', null)" class="text-xs font-semibold hover:underline ml-4">Tutup</button>
        </div>
    @endif

    <!-- Tabs: Pending vs Riwayat -->
    <div class="flex items-center gap-1 border-b border-current/10 pb-2">
        <button
            type="button"
            wire:click="$set('tab', 'pending')"
            class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition flex items-center gap-1.5 {{ $tab === 'pending' ? 'bg-[#28543e]/15 dark:bg-[#bad6ae]/20 text-[#28543e] dark:text-[#bad6ae]' : 'text-[#637067] dark:text-[#b2beb2] hover:bg-current/5' }}"
        >
            <span>Menunggu</span>
            @if ($pendingCount > 0)
                <span class="px-1.5 py-0.5 text-[11px] rounded-full bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b]">
                    {{ $pendingCount }}
                </span>
            @endif
        </button>
        <button
            type="button"
            wire:click="$set('tab', 'history')"
            class="px-3.5 py-1.5 rounded-lg text-sm font-semibold transition {{ $tab === 'history' ? 'bg-[#28543e]/15 dark:bg-[#bad6ae]/20 text-[#28543e] dark:text-[#bad6ae]' : 'text-[#637067] dark:text-[#b2beb2] hover:bg-current/5' }}"
        >
            Riwayat (Terkirim & Dibatalkan)
        </button>
    </div>

    <!-- Reminders List -->
    <div class="space-y-3">
        @forelse ($deliveries as $del)
            @php
                $reminderUrl = $del->reminder?->url;
                $hasUrl = is_string($reminderUrl) && trim($reminderUrl) !== '';
                $localRemindAt = $del->remind_at->setTimezone($timezone);
                $localSentAt = $del->sent_at?->setTimezone($timezone);
            @endphp
            <div class="bg-[#fffefa] dark:bg-[#1f2c25] p-4 rounded-2xl shadow-sm border border-current/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="text-2xl shrink-0">⏰</span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($hasUrl)
                                <a href="{{ $reminderUrl }}" class="text-base font-semibold text-[#263c32] dark:text-[#f3f1e8] hover:text-[#28543e] dark:hover:text-[#bad6ae] hover:underline">
                                    {{ $del->reminder?->title ?: 'Pengingat' }}
                                </a>
                            @else
                                <h3 class="text-base font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                                    {{ $del->reminder?->title ?: 'Pengingat' }}
                                </h3>
                            @endif

                            @if ($tab === 'history')
                                @if ($del->status === \App\Core\Enums\ReminderDeliveryStatus::Sent)
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-md bg-[#28543e]/15 text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                                        Terkirim
                                    </span>
                                @elseif ($del->status === \App\Core\Enums\ReminderDeliveryStatus::Cancelled)
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-md bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        Dibatalkan
                                    </span>
                                @elseif ($del->status === \App\Core\Enums\ReminderDeliveryStatus::Failed)
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-md bg-rose-100 text-[#ad3f45] dark:bg-rose-950/50 dark:text-[#ffafb1]">
                                        Gagal
                                    </span>
                                @endif
                            @endif
                        </div>

                        @if ($del->reminder?->body)
                            <p class="text-xs text-[#637067] dark:text-[#b2beb2] mt-0.5">{{ $del->reminder->body }}</p>
                        @endif

                        <span class="text-xs font-medium text-[#28543e] dark:text-[#bad6ae] block mt-1">
                            <x-heroicon-o-calendar class="mr-1 inline-block size-4 align-text-bottom" />
                            @if ($localSentAt)
                                Terkirim: {{ $localSentAt->translatedFormat('d M Y, H:i') }} ({{ $localSentAt->diffForHumans() }})
                            @else
                                Dijadwalkan: {{ $localRemindAt->translatedFormat('d M Y, H:i') }} ({{ $localRemindAt->diffForHumans() }})
                            @endif
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex flex-wrap items-center gap-2 self-end sm:self-auto text-xs shrink-0">
                    @if ($hasUrl && $reminderUrl !== '/organizer/reminders')
                        <a href="{{ $reminderUrl }}" class="px-3 py-1.5 font-semibold text-[#28543e] dark:text-[#bad6ae] hover:underline">
                            Buka →
                        </a>
                    @endif

                    @if ($tab === 'pending')
                        <button type="button" wire:click="snoozeOneHour('{{ $del->id }}')" class="px-3 py-1.5 border border-current/10 rounded-xl hover:bg-current/5 text-[#263c32] dark:text-[#b2beb2]">
                            +1 Jam
                        </button>
                        <button type="button" wire:click="snoozeTomorrowMorning('{{ $del->id }}')" class="px-3 py-1.5 border border-current/10 rounded-xl hover:bg-current/5 text-[#263c32] dark:text-[#b2beb2]">
                            Besok 08:00
                        </button>
                        <button type="button" wire:click="cancelDelivery('{{ $del->id }}')" class="px-3 py-1.5 text-[#ad3f45] dark:text-[#ffafb1] hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl">
                            Batalkan
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-[#fffefa] dark:bg-[#1f2c25] p-12 text-center rounded-2xl border border-current/10">
                <p class="text-sm text-[#637067] dark:text-[#b2beb2]">
                    {{ $tab === 'history' ? 'Belum ada riwayat pengingat yang terkirim atau dibatalkan.' : 'Tidak ada pengingat yang menunggu saat ini.' }}
                </p>
            </div>
        @endforelse
    </div>

    <!-- Quick Manual Reminder Modal -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-[#fffefa] dark:bg-[#1f2c25] rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 border border-current/10">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-[#263c32] dark:text-[#f3f1e8]">Buat Pengingat Cepat</h3>
                    <button type="button" wire:click="closeCreateModal" aria-label="Tutup" class="p-1 text-[#637067] hover:text-[#263c32] dark:hover:text-white">
                        <x-heroicon-o-x-mark class="size-5" />
                    </button>
                </div>

                <form wire:submit.prevent="createQuickReminder" class="space-y-3 text-sm">
                    <div>
                        <label class="block font-medium text-[#263c32] dark:text-[#b2beb2] mb-1">Judul Pengingat *</label>
                        <input
                            type="text"
                            wire:model="quickTitle"
                            placeholder="cth: Minum vitamin, Ambil laundry..."
                            class="w-full px-3 py-2 border rounded-xl bg-current/5 border-current/10 text-[#263c32] dark:text-[#f3f1e8]"
                            required
                        />
                        @error('quickTitle') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-[#263c32] dark:text-[#b2beb2] mb-1">Tanggal *</label>
                            <input
                                type="date"
                                wire:model="quickDate"
                                class="w-full px-3 py-2 border rounded-xl bg-current/5 border-current/10 text-[#263c32] dark:text-[#f3f1e8]"
                                required
                            />
                            @error('quickDate') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-medium text-[#263c32] dark:text-[#b2beb2] mb-1">Jam ({{ $timezone }}) *</label>
                            <input
                                type="time"
                                wire:model="quickTime"
                                class="w-full px-3 py-2 border rounded-xl bg-current/5 border-current/10 text-[#263c32] dark:text-[#f3f1e8]"
                                required
                            />
                            @error('quickTime') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-[#263c32] dark:text-[#b2beb2] mb-1">Catatan (Opsional)</label>
                        <textarea
                            wire:model="quickNote"
                            rows="2"
                            placeholder="Detail tambahan..."
                            class="w-full px-3 py-2 border rounded-xl bg-current/5 border-current/10 text-[#263c32] dark:text-[#f3f1e8]"
                        ></textarea>
                        @error('quickNote') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-medium text-[#263c32] dark:text-[#b2beb2] mb-1">Penerima</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-current/10 cursor-pointer {{ $quickTarget === 'self' ? 'bg-[#28543e]/10 border-[#28543e] dark:bg-[#bad6ae]/15 dark:border-[#bad6ae]' : '' }}">
                                <input type="radio" wire:model.live="quickTarget" value="self" class="text-[#28543e]" />
                                <span class="text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">Saya Sendiri</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border border-current/10 cursor-pointer {{ $quickTarget === 'household' ? 'bg-[#28543e]/10 border-[#28543e] dark:bg-[#bad6ae]/15 dark:border-[#bad6ae]' : '' }}">
                                <input type="radio" wire:model.live="quickTarget" value="household" class="text-[#28543e]" />
                                <span class="text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">Seluruh Keluarga</span>
                            </label>
                        </div>
                        @error('quickTarget') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3">
                        <button type="button" wire:click="closeCreateModal" class="px-4 py-2 text-sm text-[#637067] hover:bg-current/5 rounded-xl">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-[#28543e] dark:bg-[#bad6ae] dark:text-[#151f1b] hover:opacity-90 rounded-xl">
                            Jadwalkan Pengingat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
