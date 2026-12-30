<div class="max-w-2xl mx-auto pb-16 space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">
                {{ $eventId ? 'Detail & Edit Acara' : 'Tambah Acara Baru' }}
            </h1>
            <p class="text-sm text-[#637067] dark:text-[#b2beb2]">
                Atur jadwal, lokasi, pengulangan, dan pengingat acara keluarga.
            </p>
        </div>
        <a href="{{ route('calendar.index') }}" class="min-h-[44px] inline-flex items-center text-sm font-semibold text-[#637067] dark:text-[#b2beb2] hover:text-[#263c32] dark:hover:text-white">
            ← Kalender
        </a>
    </div>

    <!-- Main Event Form -->
    <form wire:submit.prevent="save" class="bg-[#fffefa] dark:bg-[#1f2c25] p-6 rounded-2xl shadow-sm border border-current/10 space-y-5">
        <!-- Title & Kind -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Judul Acara <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    wire:model="title"
                    placeholder="cth: Kontrol Dokter Anak, Arisan Keluarga..."
                    class="w-full px-4 py-2.5 bg-current/5 border border-current/10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#28543e] dark:focus:ring-[#bad6ae] text-[#263c32] dark:text-[#f3f1e8]"
                    required
                />
                @error('title') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Jenis Acara
                </label>
                <select wire:model.live="kind" class="w-full px-3 py-2.5 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]">
                    <option value="event">Acara Keluarga</option>
                    <option value="birthday">Ulang Tahun</option>
                    <option value="anniversary">Anniversary</option>
                </select>
                @error('kind') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        @if ($kind === 'birthday')
            <div class="sm:w-1/2">
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Tahun Lahir (Opsional)
                </label>
                <input
                    type="number"
                    wire:model="birth_year"
                    placeholder="cth: 1995"
                    class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                />
                <span class="text-xs text-[#637067] mt-1 block">Digunakan untuk menghitung usia otomatis di kalender.</span>
                @error('birth_year') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        @endif

        <!-- All Day Toggle -->
        <div class="flex items-center gap-2">
            <input type="checkbox" id="event_all_day" wire:model.live="all_day" class="w-4 h-4 rounded text-[#28543e] border-current/20" />
            <label for="event_all_day" class="text-sm font-medium text-[#263c32] dark:text-[#f3f1e8] cursor-pointer">
                Sepanjang hari
            </label>
        </div>

        <!-- Start / End Date & Time -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Tanggal Mulai <span class="text-rose-500">*</span>
                </label>
                <input
                    type="date"
                    wire:model="start_date"
                    class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                    required
                />
                @error('start_date') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Tanggal Selesai (Opsional)
                </label>
                <input
                    type="date"
                    wire:model="end_date"
                    class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                />
                @error('end_date') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            @if (! $all_day)
                <div>
                    <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                        Jam Mulai <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="time"
                        wire:model="start_time"
                        class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                        required
                    />
                    @error('start_time') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                        Jam Selesai
                    </label>
                    <input
                        type="time"
                        wire:model="end_time"
                        class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                    />
                    @error('end_time') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            @endif
        </div>

        <!-- Location & Member -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Lokasi (Opsional)
                </label>
                <input
                    type="text"
                    wire:model="location"
                    placeholder="cth: RS Hermina, Rumah Nenek..."
                    class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                />
                @error('location') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Untuk Anggota Keluarga
                </label>
                <select wire:model="for_user_id" class="w-full px-3 py-2 bg-current/5 border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]">
                    <option value="">Seluruh Keluarga</option>
                    @foreach ($members as $member)
                        @if ($member->user)
                            <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                        @endif
                    @endforeach
                </select>
                @error('for_user_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
        </div>

        <!-- Description -->
        <div>
            <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                Deskripsi / Catatan
            </label>
            <textarea
                wire:model="description"
                rows="3"
                placeholder="Catatan acara, barang yang perlu dibawa, dll..."
                class="w-full px-4 py-2 bg-current/5 border border-current/10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#28543e] dark:focus:ring-[#bad6ae] text-[#263c32] dark:text-[#f3f1e8]"
            ></textarea>
            @error('description') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Color -->
        <div>
            <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-2">
                Warna Label Kalender
            </label>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($colorPresets as $preset)
                    <button
                        type="button"
                        wire:click="$set('color', '{{ $preset }}')"
                        class="w-7 h-7 rounded-full border border-black/15 transition {{ strtolower($color) === strtolower($preset) ? 'ring-2 ring-offset-2 ring-[#28543e] dark:ring-[#bad6ae] scale-110' : '' }}"
                        style="background-color: {{ $preset }}"
                        title="{{ $preset }}"
                    ></button>
                @endforeach
                <input
                    type="color"
                    wire:model.live="color"
                    class="w-9 h-8 rounded-lg border border-current/15 bg-transparent cursor-pointer"
                    aria-label="Pilih warna kustom"
                />
            </div>
            @error('color') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Recurrence -->
        <div class="p-4 bg-current/5 rounded-xl border border-current/10 space-y-3">
            <div>
                <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">
                    Pengulangan
                </label>
                <select wire:model.live="recurrencePreset" class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]">
                    <option value="none">Sekali Saja (Tidak Berulang)</option>
                    <option value="daily">Setiap Hari</option>
                    <option value="weekly">Setiap Minggu</option>
                    <option value="monthly">Setiap Bulan</option>
                    <option value="yearly">Setiap Tahun</option>
                    <option value="custom">Kustom (RRULE)</option>
                </select>
            </div>

            @if ($recurrencePreset === 'custom')
                <div>
                    <label class="block text-xs font-semibold text-[#637067] mb-1">String RFC 5545 RRULE</label>
                    <input
                        type="text"
                        wire:model="customRrule"
                        placeholder="cth: FREQ=MONTHLY;BYMONTHDAY=15"
                        class="w-full px-3 py-1.5 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-lg text-sm text-[#263c32] dark:text-[#f3f1e8]"
                    />
                </div>
            @endif
        </div>

        <!-- Reminder Offsets -->
        <div class="p-4 bg-current/5 rounded-xl border border-current/10 space-y-2.5">
            <label class="block text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                <x-heroicon-o-bell class="mr-1 inline-block size-4 align-text-bottom" /> Pengingat Acara
            </label>
            <p class="text-xs text-[#637067] dark:text-[#b2beb2]">
                Pilih satu atau lebih waktu pengingat sebelum acara dimulai.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                @foreach ($reminderOffsetOptions as $minutes => $label)
                    <label class="flex items-center gap-2 p-2 rounded-xl bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 text-sm text-[#263c32] dark:text-[#f3f1e8] cursor-pointer">
                        <input
                            type="checkbox"
                            wire:model="reminder_offsets"
                            value="{{ $minutes }}"
                            class="w-4 h-4 rounded text-[#28543e] border-current/20"
                        />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('reminder_offsets') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-current/10">
            <div>
                @if ($eventId)
                    <button
                        type="button"
                        wire:click="deleteEvent"
                        wire:confirm="Yakin ingin menghapus acara ini beserta semua pengingatnya?"
                        class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-[#ad3f45] dark:text-[#ffafb1] hover:bg-rose-500/10 rounded-xl transition"
                    >
                        <x-heroicon-o-trash class="size-4" />
                        Hapus Acara
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('calendar.index') }}" class="min-h-[44px] inline-flex items-center px-4 py-2 text-sm text-[#637067] dark:text-[#b2beb2] hover:bg-current/5 rounded-xl">
                    Batal
                </a>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="min-h-[44px] px-5 py-2.5 bg-[#28543e] hover:opacity-90 text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-sm font-semibold rounded-xl shadow-sm transition"
                >
                    {{ $eventId ? 'Simpan Perubahan' : 'Simpan Acara' }}
                </button>
            </div>
        </div>
    </form>

    <!-- EventException Management for Recurring Events -->
    @if ($eventId && $hasPersistedRecurrence)
        <div class="bg-[#fffefa] dark:bg-[#1f2c25] p-6 rounded-2xl shadow-sm border border-current/10 space-y-4">
            <div>
                <h2 class="text-lg font-bold text-[#263c32] dark:text-[#f3f1e8]">
                    Pengecualian Tanggal Berulang
                </h2>
                <p class="text-xs text-[#637067] dark:text-[#b2beb2] mt-0.5">
                    Batalkan atau jadwalkan ulang satu tanggal tertentu tanpa mengubah seri acara berulang lainnya.
                </p>
            </div>

            @if ($exceptionStatusMessage)
                <div class="p-3 rounded-xl bg-[#28543e]/10 dark:bg-[#bad6ae]/15 text-[#28543e] dark:text-[#bad6ae] text-xs font-medium">
                    {{ $exceptionStatusMessage }}
                </div>
            @endif

            <!-- Add Exception Form -->
            <form wire:submit.prevent="addException" class="p-4 bg-current/5 rounded-xl border border-current/10 space-y-3 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Tanggal Asli *</label>
                        <input
                            type="date"
                            wire:model="exceptionDate"
                            class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                            required
                        />
                        @error('exceptionDate') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Tindakan</label>
                        <select wire:model.live="exceptionAction" class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]">
                            <option value="cancel">Batalkan tanggal ini saja</option>
                            <option value="reschedule">Jadwalkan ulang tanggal ini</option>
                        </select>
                    </div>
                </div>

                @if ($exceptionAction === 'reschedule')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Tanggal Pengganti *</label>
                            <input
                                type="date"
                                wire:model="exceptionNewDate"
                                class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                                required
                            />
                            @error('exceptionNewDate') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Judul Khusus (Opsional)</label>
                            <input
                                type="text"
                                wire:model="exceptionOverrideTitle"
                                placeholder="Kosongkan jika sama"
                                class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                            />
                        </div>
                        @if (! $all_day)
                            <div>
                                <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Jam Mulai Baru (Opsional)</label>
                                <input
                                    type="time"
                                    wire:model="exceptionStartTime"
                                    class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] mb-1">Jam Selesai Baru (Opsional)</label>
                                <input
                                    type="time"
                                    wire:model="exceptionEndTime"
                                    class="w-full px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm text-[#263c32] dark:text-[#f3f1e8]"
                                />
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex justify-end pt-1">
                    <button type="submit" class="px-4 py-2 bg-[#28543e] hover:opacity-90 text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-xs font-semibold rounded-xl transition">
                        + Tambah Pengecualian
                    </button>
                </div>
            </form>

            <!-- Existing Exceptions List -->
            @if ($exceptions->isNotEmpty())
                <div class="space-y-2">
                    @foreach ($exceptions as $ex)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-current/10 text-xs">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                                        {{ $ex->original_date->translatedFormat('d M Y') }}
                                    </span>
                                    @if ($ex->is_cancelled)
                                        <span class="px-2 py-0.5 rounded-md bg-rose-100 text-[#ad3f45] dark:bg-rose-950/50 dark:text-[#ffafb1] font-semibold">
                                            Dibatalkan
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-[#87571f] dark:bg-amber-950/50 dark:text-[#edc48b] font-semibold">
                                            Dijadwalkan Ulang
                                        </span>
                                    @endif
                                </div>
                                @if (! $ex->is_cancelled && is_array($ex->override))
                                    <p class="text-[#637067] dark:text-[#b2beb2]">
                                        @if (! empty($ex->override['new_date']))
                                            Pindah ke {{ \Carbon\CarbonImmutable::parse((string) $ex->override['new_date'])->translatedFormat('d M Y') }}
                                        @endif
                                        @if (! empty($ex->override['start_time']))
                                            · {{ $ex->override['start_time'] }}@if (! empty($ex->override['end_time']))–{{ $ex->override['end_time'] }}@endif
                                        @endif
                                        @if (! empty($ex->override['title']))
                                            · "{{ $ex->override['title'] }}"
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <button
                                type="button"
                                wire:click="removeException('{{ $ex->id }}')"
                                class="min-h-[36px] px-2.5 py-1 text-[#ad3f45] dark:text-[#ffafb1] hover:bg-rose-500/10 rounded-lg font-semibold"
                            >
                                Hapus
                            </button>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-[#637067] italic">Belum ada pengecualian untuk acara berulang ini.</p>
            @endif
        </div>
    @endif
</div>
