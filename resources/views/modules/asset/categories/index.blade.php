<div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('assets.index') }}" class="text-xs text-[#637067] hover:text-[#263c32] dark:hover:text-white">
                    ← Kembali ke Aset
                </a>
            </div>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">
                Kategori Aset
            </h1>
            <p class="text-sm text-[#637067] dark:text-[#637067]">
                Kelola kategori peralatan, kendaraan, dan pengaturan pelacakan meter (km / jam)
            </p>
        </div>
    </div>

    {{-- Sub Navigation Tabs --}}
    <div class="mb-6 flex flex-wrap gap-2 border-b border-current/10 pb-3">
        <a href="{{ route('assets.index') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-cube class="mr-1 inline-block size-4 align-text-bottom" /> Aset
        </a>
        <a href="{{ route('assets.maintenance') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-wrench class="mr-1 inline-block size-4 align-text-bottom" /> Perawatan
        </a>
        <a href="{{ route('assets.documents') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-document-text class="mr-1 inline-block size-4 align-text-bottom" /> Dokumen & Pajak
        </a>
        <a href="{{ route('assets.issues') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-exclamation-circle class="mr-1 inline-block size-4 align-text-bottom" /> Kerusakan
        </a>
        <a href="{{ route('assets.vendors') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-user class="mr-1 inline-block size-4 align-text-bottom" /> Vendor / Teknisi
        </a>
        <a href="{{ route('assets.locations') }}" class="rounded-lg px-3.5 py-1.5 text-sm font-medium text-[#637067] hover:bg-current/5 dark:text-[#637067]">
            <x-heroicon-o-map-pin class="mr-1 inline-block size-4 align-text-bottom" /> Lokasi
        </a>
        <a href="{{ route('assets.categories') }}" class="rounded-lg bg-[#28543e]/10 px-3.5 py-1.5 text-sm font-semibold text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
            <x-heroicon-o-tag class="mr-1 inline-block size-4 align-text-bottom" /> Kategori ({{ $categories->count() }})
        </a>
    </div>

    {{-- Form Tambah Kategori Baru --}}
    <div class="mb-6 rounded-2xl border border-current/10 bg-[#fffefa] p-4 shadow-xs dark:bg-[#1f2c25]">
        <h2 class="mb-3 text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">Tambah Kategori Aset Baru</h2>
        <form wire:submit="createCategory" class="space-y-3">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[11px] font-medium text-[#637067]">Nama Kategori</label>
                    <input type="text" wire:model="newName" placeholder="mis. Genset, Pompa Sumur, Sepeda Listrik" class="w-full rounded-xl border border-current/10 bg-current/5 px-3.5 py-2 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]" required />
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-medium text-[#637067]">Ikon</label>
                    <select wire:model="newIcon" class="w-full rounded-xl border border-current/10 bg-current/5 px-3 py-2 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]">
                        @foreach($iconOptions as $iconKey => $iconLabel)
                            <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex cursor-pointer items-center gap-2 text-xs text-[#263c32] dark:text-[#b2beb2]">
                    <input type="checkbox" wire:model.live="newTracksMeter" class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e] dark:focus:ring-[#bad6ae]" />
                    <span>Lacak Meter (Odometer / Jam Operasi)</span>
                </label>

                @if($newTracksMeter)
                    <select wire:model="newMeterUnit" class="rounded-lg border border-current/10 bg-current/5 px-2.5 py-1 text-xs text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:bg-current/5 dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]">
                        <option value="km">Kilometer (km)</option>
                        <option value="hour">Jam Operasi (jam)</option>
                    </select>
                @endif

                <label class="flex cursor-pointer items-center gap-2 text-xs text-[#263c32] dark:text-[#b2beb2]">
                    <input type="checkbox" wire:model.live="newIsVehicle" class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e] dark:focus:ring-[#bad6ae]" />
                    <span>Kategori Kendaraan (punya plat nomor)</span>
                </label>

                <button type="submit" class="ml-auto rounded-xl bg-[#28543e] px-4 py-2 text-xs font-semibold text-white shadow-xs hover:opacity-90 dark:bg-[#bad6ae] dark:text-[#151f1b]">
                    + Tambah Kategori
                </button>
            </div>
        </form>
        @error('newName') <span class="mt-1 block text-xs text-rose-500">{{ $message }}</span> @enderror
        @error('delete') <span class="mt-1 block text-xs text-rose-500">{{ $message }}</span> @enderror
    </div>

    {{-- List Kategori --}}
    <div class="divide-y divide-current/10 rounded-2xl border border-current/10 bg-[#fffefa] shadow-xs dark:bg-[#1f2c25]">
        @foreach($categories as $cat)
            <div class="p-4">
                @if($editingId === $cat->id)
                    <form wire:submit="updateCategory" class="space-y-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <input type="text" wire:model="editName" class="w-full rounded-lg border border-current/10 bg-current/5 px-3 py-1.5 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]" required />
                                @error('editName') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <select wire:model="editIcon" class="w-full rounded-lg border border-current/10 bg-current/5 px-2.5 py-1.5 text-sm text-[#263c32] focus:border-[#28543e] focus:outline-hidden dark:text-[#f3f1e8] dark:focus:border-[#bad6ae]">
                                    @foreach($iconOptions as $iconKey => $iconLabel)
                                        <option value="{{ $iconKey }}">{{ $iconLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <label class="flex cursor-pointer items-center gap-2 text-xs text-[#263c32] dark:text-[#b2beb2]">
                                <input type="checkbox" wire:model.live="editTracksMeter" class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e] dark:focus:ring-[#bad6ae]" />
                                <span>Lacak Meter</span>
                            </label>

                            @if($editTracksMeter)
                                <select wire:model="editMeterUnit" class="rounded-lg border border-current/10 bg-current/5 px-2.5 py-1 text-xs text-[#263c32] dark:text-[#f3f1e8]">
                                    <option value="km">Kilometer (km)</option>
                                    <option value="hour">Jam Operasi (jam)</option>
                                </select>
                            @endif

                            <label class="flex cursor-pointer items-center gap-2 text-xs text-[#263c32] dark:text-[#b2beb2]">
                                <input type="checkbox" wire:model.live="editIsVehicle" class="h-4 w-4 rounded border-current/15 text-[#28543e] focus:ring-[#28543e] dark:focus:ring-[#bad6ae]" />
                                <span>Kendaraan</span>
                            </label>

                            <div class="ml-auto flex items-center gap-2">
                                <button type="button" wire:click="$set('editingId', null)" class="text-xs text-[#637067] hover:text-[#263c32] dark:hover:text-[#f3f1e8]">Batal</button>
                                <button type="submit" class="rounded-lg bg-[#28543e] px-3 py-1.5 text-xs font-semibold text-white dark:bg-[#bad6ae] dark:text-[#151f1b]">Simpan</button>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-current/5 text-sm">
                                <x-heroicon-o-tag class="size-4 text-[#28543e] dark:text-[#bad6ae]" />
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">{{ $cat->name }}</span>
                                    @if($cat->meter_unit)
                                        <span class="rounded-md bg-[#28543e]/10 px-2 py-0.5 text-[11px] font-medium text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                                            Meter: {{ $cat->meter_unit->label() }}
                                        </span>
                                    @endif
                                    @if($cat->is_vehicle)
                                        <span class="rounded-md bg-cyan-500/15 px-2 py-0.5 text-[11px] font-medium text-cyan-700 dark:text-cyan-400">
                                            Kendaraan
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs text-[#637067]">
                                    {{ $cat->assets_count }} aset · Ikon: {{ $iconOptions[$cat->icon ?? 'boxes'] ?? ($cat->icon ?? 'boxes') }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <button wire:click="edit('{{ $cat->id }}')" class="text-xs font-medium text-[#637067] hover:text-[#263c32] dark:hover:text-[#f3f1e8]">
                                Edit
                            </button>
                            @if($cat->assets_count === 0)
                                <button wire:click="deleteCategory('{{ $cat->id }}')" wire:confirm="Hapus kategori '{{ $cat->name }}'?" class="text-xs font-medium text-rose-500 hover:text-[#ad3f45]">
                                    Hapus
                                </button>
                            @else
                                <span class="text-[11px] text-[#637067]" title="Tidak dapat dihapus karena masih digunakan aset">Digunakan</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
