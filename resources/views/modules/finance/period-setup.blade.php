<div class="mx-auto max-w-2xl space-y-6 pb-16">
    <div>
        <h1 class="font-serif text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">
            {{ $isAlreadyActive ? __('Atur Periode Keuangan') : __('Tetapkan Periode Keuangan') }}
        </h1>
        <p class="mt-1 text-sm text-[#637067] dark:text-[#b2beb2]">
            {{ $isAlreadyActive
                ? __('Sesuaikan tanggal mulai dan selesai periode sesuai jadwal gajian Anda (mis. tgl 22, 23, 24, 25, 26, atau tgl 1).')
                : __('Menu Keuangan terkunci hingga tanggal mulai dan selesai periode aktif ditetapkan.') }}
        </p>
    </div>

    @if ($previousStart && $previousEnd && ! $isAlreadyActive)
        <div class="flex items-start gap-3 rounded-2xl border border-[#87571f]/25 bg-[#87571f]/10 p-4 text-sm text-[#87571f] dark:border-[#edc48b]/30 dark:bg-[#edc48b]/10 dark:text-[#edc48b]" role="status">
            <x-heroicon-o-lock-closed class="mt-0.5 size-5 shrink-0" />
            <div>
                <p class="font-semibold">{{ __('Periode Sebelumnya Telah Berakhir') }}</p>
                <p class="mt-0.5 text-xs opacity-90">
                    {{ __('Periode :start – :end sudah selesai. Silakan tetapkan tanggal mulai dan selesai periode baru untuk membuka kembali menu Keuangan.', ['start' => $previousStart, 'end' => $previousEnd]) }}
                </p>
            </div>
        </div>
    @elseif (! $isAlreadyActive)
        <div class="flex items-start gap-3 rounded-2xl border border-[#87571f]/25 bg-[#87571f]/10 p-4 text-sm text-[#87571f] dark:border-[#edc48b]/30 dark:bg-[#edc48b]/10 dark:text-[#edc48b]" role="status">
            <x-heroicon-o-lock-closed class="mt-0.5 size-5 shrink-0" />
            <div>
                <p class="font-semibold">{{ __('Menu Keuangan Terkunci') }}</p>
                <p class="mt-0.5 text-xs opacity-90">
                    {{ __('Belum ada periode keuangan aktif untuk hari ini. Tetapkan tanggal mulai dan selesai periode di bawah ini.') }}
                </p>
            </div>
        </div>
    @elseif ($activePeriodLabel)
        <div class="flex items-start gap-3 rounded-2xl border border-[#28543e]/20 bg-[#28543e]/5 p-4 text-sm text-[#263c32] dark:border-[#bad6ae]/25 dark:bg-[#bad6ae]/10 dark:text-[#f3f1e8]">
            <x-heroicon-o-calendar-days class="mt-0.5 size-5 shrink-0 text-[#28543e] dark:text-[#bad6ae]" />
            <div>
                <p class="font-semibold">{{ __('Periode Aktif Saat Ini') }}</p>
                <p class="mt-0.5 text-xs text-[#637067] dark:text-[#b2beb2]">{{ $activePeriodLabel }}</p>
            </div>
        </div>
    @endif

    @if ($activeSettingId !== null)
        <div class="grid grid-cols-1 gap-2 rounded-2xl bg-current/5 p-1.5 sm:grid-cols-2">
            <button type="button"
                wire:click="switchMode('edit_active')"
                class="min-h-11 rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ $mode === 'edit_active' ? 'bg-[#fffefa] text-[#263c32] shadow-xs dark:bg-[#1f2c25] dark:text-[#f3f1e8]' : 'text-[#637067] hover:text-[#263c32] dark:text-[#b2beb2] dark:hover:text-white' }}">
                {{ __('Ubah Periode Aktif') }}
            </button>
            <button type="button"
                wire:click="switchMode('start_new')"
                class="min-h-11 rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ $mode === 'start_new' ? 'bg-[#fffefa] text-[#263c32] shadow-xs dark:bg-[#1f2c25] dark:text-[#f3f1e8]' : 'text-[#637067] hover:text-[#263c32] dark:text-[#b2beb2] dark:hover:text-white' }}">
                {{ __('Mulai Periode Baru (Gajian Masuk)') }}
            </button>
        </div>
    @endif

    <x-card :title="$mode === 'edit_active' ? __('Sesuaikan Rentang Periode Aktif') : __('Rentang Periode Baru')">
        <form wire:submit="save" class="space-y-5">
            {{-- 1-Tap Payday Presets --}}
            <div class="space-y-2">
                <span class="block text-xs font-semibold text-[#637067] dark:text-[#b2beb2]">
                    {{ __('Preset Cepat Tanggal Gajian') }}
                </span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($paydayPresets as $day)
                        <button type="button"
                            wire:click="applyPaydayPreset({{ $day }})"
                            class="min-h-[36px] rounded-xl border border-current/15 bg-current/5 px-3 py-1.5 text-xs font-semibold text-[#263c32] transition-colors hover:border-[#28543e]/40 hover:bg-[#28543e]/10 dark:text-[#f3f1e8] dark:hover:border-[#bad6ae]/40 dark:hover:bg-[#bad6ae]/15">
                            {{ __('Tgl :day', ['day' => $day]) }}
                        </button>
                    @endforeach
                    <button type="button"
                        wire:click="applyStartToday"
                        class="min-h-[36px] rounded-xl border border-[#28543e]/30 bg-[#28543e]/10 px-3 py-1.5 text-xs font-semibold text-[#28543e] transition-colors hover:bg-[#28543e]/15 dark:border-[#bad6ae]/30 dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                        {{ __('Mulai Hari Ini') }}
                    </button>
                </div>
            </div>

            @if ($mode === 'start_new' && $activeSettingId !== null)
                <p class="rounded-xl bg-amber-500/10 px-3.5 py-2.5 text-xs text-[#87571f] dark:text-[#edc48b]">
                    {{ __('Jika tanggal mulai baru berada di dalam periode aktif, periode sebelumnya akan otomatis ditutup sehari sebelum tanggal mulai baru.') }}
                </p>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="period-start-date" class="mb-2 block text-sm font-medium text-[#263c32] dark:text-[#f3f1e8]">
                        {{ __('Tanggal Mulai') }}
                    </label>
                    <input id="period-start-date"
                        type="date"
                        wire:model.live="start_date"
                        required
                        class="min-h-11 w-full rounded-xl border border-current/25 bg-transparent px-3 text-sm text-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#28543e] dark:focus-visible:outline-[#bad6ae]" />
                    @error('start_date')
                        <p class="mt-1.5 text-xs font-medium text-[#ad3f45] dark:text-[#ffafb1]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="period-end-date" class="mb-2 block text-sm font-medium text-[#263c32] dark:text-[#f3f1e8]">
                        {{ __('Tanggal Selesai') }}
                    </label>
                    <input id="period-end-date"
                        type="date"
                        wire:model.live="end_date"
                        required
                        class="min-h-11 w-full rounded-xl border border-current/25 bg-transparent px-3 text-sm text-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#28543e] dark:focus-visible:outline-[#bad6ae]" />
                    @error('end_date')
                        <p class="mt-1.5 text-xs font-medium text-[#ad3f45] dark:text-[#ffafb1]" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($durationDays !== null)
                <p class="inline-flex items-center gap-1.5 rounded-full bg-current/5 px-3 py-1 text-xs font-semibold text-[#637067] dark:text-[#b2beb2]">
                    <x-heroicon-o-clock class="size-3.5" />
                    {{ __('Durasi: :days hari', ['days' => $durationDays]) }}
                </p>
            @endif

            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <a href="{{ $isAlreadyActive ? route('finance.index') : url('/') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-current/20 px-4 py-2.5 text-sm font-semibold text-current transition-colors hover:bg-current/5">
                    {{ $isAlreadyActive ? __('Kembali ke Keuangan') : __('Kembali ke Beranda') }}
                </a>
                <button type="submit"
                    wire:loading.attr="disabled"
                    x-bind:disabled="$store.network?.isOffline"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-[#28543e] px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-opacity hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed dark:bg-[#bad6ae] dark:text-[#151f1b]">
                    <x-heroicon-o-check class="size-4" />
                    <span>{{ $mode === 'edit_active' ? __('Simpan Perubahan Periode') : __('Simpan & Buka Keuangan') }}</span>
                </button>
            </div>
        </form>
    </x-card>

    @if ($history->isNotEmpty())
        <x-card :title="__('Riwayat Periode')">
            <div class="space-y-2">
                @foreach ($history as $item)
                    @php
                        $isCurrentRow = $activeSettingId !== null && $item->id === $activeSettingId;
                        $isExpiredRow = $item->ends_on !== null && $item->ends_on < $today;
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-current/10 bg-current/[0.03] px-3.5 py-2.5 text-xs">
                        <div>
                            <span class="font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                                {{ $item->effective_on->translatedFormat('d M Y') }} – {{ $item->ends_on?->translatedFormat('d M Y') ?? __('Berjalan') }}
                            </span>
                            <span class="ml-2 text-[#637067] dark:text-[#b2beb2]">
                                ({{ __('mulai tgl :day', ['day' => $item->start_day]) }})
                            </span>
                        </div>
                        @if ($isCurrentRow)
                            <span class="rounded-full bg-[#28543e]/15 px-2.5 py-0.5 font-semibold text-[#28543e] dark:bg-[#bad6ae]/20 dark:text-[#bad6ae]">
                                {{ __('Aktif') }}
                            </span>
                        @elseif ($isExpiredRow)
                            <span class="rounded-full bg-current/10 px-2.5 py-0.5 font-semibold text-[#637067] dark:text-[#b2beb2]">
                                {{ __('Selesai') }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
</div>
