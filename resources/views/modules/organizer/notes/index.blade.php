<div class="space-y-5 max-w-6xl mx-auto pb-16">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#263c32] dark:text-[#f3f1e8]">Vault Catatan</h1>
            <p class="text-sm text-[#637067] dark:text-[#b2beb2]">Simpan link, Maps, foto, video, &amp; pengingat rutin.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            @if ($storageBytes > 0)
                <span class="whitespace-nowrap px-3 py-1.5 rounded-xl bg-current/5 text-[11px] font-semibold text-[#637067] dark:text-[#b2beb2]">
                    Media Vault: {{ $storageLabel }}
                </span>
            @endif
            <button type="button" wire:click="$set('showCategoryModal', true)" class="inline-flex min-h-[44px] whitespace-nowrap items-center gap-1.5 px-3.5 py-2 border border-current/15 hover:bg-current/5 text-[#263c32] dark:text-[#f3f1e8] text-xs font-semibold rounded-xl transition">
                Kelola Kategori
            </button>
            <a href="{{ route('organizer.notes.create') }}" class="inline-flex min-h-[44px] whitespace-nowrap items-center gap-2 px-4 py-2 bg-[#28543e] hover:opacity-90 text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-sm font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat Catatan
            </a>
        </div>
    </div>

    <!-- Search, Sort & View Tabs -->
    <div class="flex flex-col lg:flex-row gap-3 lg:items-center justify-between">
        <div class="flex flex-col sm:flex-row gap-2 flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari judul, isi, link, lokasi, atau checklist..."
                class="flex-1 sm:max-w-sm px-4 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#28543e] dark:focus:ring-[#bad6ae] text-[#263c32] dark:text-[#f3f1e8]"
            />
            <select wire:model.live="sortBy" aria-label="Urutkan catatan" class="min-h-[38px] px-3 py-2 bg-[#fffefa] dark:bg-[#1f2c25] border border-current/10 rounded-xl text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                <option value="updated_desc">Terbaru diubah</option>
                <option value="created_desc">Terbaru dibuat</option>
                <option value="title_asc">Judul A–Z</option>
                <option value="category">Kategori</option>
                <option value="reminder_asc">Pengingat terdekat</option>
            </select>
        </div>

        <div class="flex items-center gap-1 bg-current/5 dark:bg-[#1f2c25] p-1 rounded-xl text-xs font-semibold text-[#637067] dark:text-[#b2beb2] w-full sm:w-auto overflow-x-auto">
            <button wire:click="$set('view', 'active')" class="min-h-[36px] px-3.5 py-1.5 rounded-lg shrink-0 {{ $view === 'active' ? 'bg-[#fffefa] dark:bg-current/10 shadow-sm text-[#263c32] dark:text-[#f3f1e8]' : '' }}">
                Aktif
            </button>
            <button wire:click="$set('view', 'archived')" class="min-h-[36px] px-3.5 py-1.5 rounded-lg shrink-0 {{ $view === 'archived' ? 'bg-[#fffefa] dark:bg-current/10 shadow-sm text-[#263c32] dark:text-[#f3f1e8]' : '' }}">
                Arsip
            </button>
            <button wire:click="$set('view', 'trash')" class="min-h-[36px] px-3.5 py-1.5 rounded-lg shrink-0 {{ $view === 'trash' ? 'bg-[#fffefa] dark:bg-current/10 shadow-sm text-[#ad3f45] dark:text-[#ffafb1]' : '' }}">
                Sampah
            </button>
        </div>
    </div>

    <!-- Category Pills -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
        <button wire:click="$set('selectedCategory', '')" class="min-h-[36px] shrink-0 px-3 py-1.5 rounded-full border font-semibold {{ $selectedCategory === '' ? 'bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] border-[#28543e] dark:border-[#bad6ae]' : 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 text-[#637067] dark:text-[#b2beb2]' }}">
            Semua Kategori
        </button>
        @foreach ($categories as $cat)
            <button wire:click="$set('selectedCategory', '{{ $cat->id }}')" class="min-h-[36px] shrink-0 px-3 py-1.5 rounded-full border font-medium {{ $selectedCategory === $cat->id ? 'bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] border-[#28543e] dark:border-[#bad6ae]' : 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 text-[#637067] dark:text-[#b2beb2]' }}">
                {{ $cat->name }}
                @if ($cat->notes_count > 0)
                    <span class="opacity-70">({{ $cat->notes_count }})</span>
                @endif
            </button>
        @endforeach
    </div>

    <!-- Content-Type Filter Chips -->
    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
        @foreach ([
            'all' => ['label' => 'Semua Isi', 'icon' => null],
            'favorites' => ['label' => 'Favorit', 'icon' => 'heroicon-o-star'],
            'media' => ['label' => 'Foto/Video', 'icon' => 'heroicon-o-photo'],
            'maps' => ['label' => 'Lokasi Maps', 'icon' => 'heroicon-o-map-pin'],
            'links' => ['label' => 'Link', 'icon' => 'heroicon-o-link'],
            'reminders' => ['label' => 'Pengingat', 'icon' => 'heroicon-o-bell'],
            'private' => ['label' => 'Privat', 'icon' => 'heroicon-o-lock-closed'],
        ] as $fKey => $fMeta)
            <button wire:click="$set('contentFilter', '{{ $fKey }}')" class="inline-flex min-h-[36px] items-center gap-1 px-2.5 py-1.5 rounded-lg border font-medium {{ $contentFilter === $fKey ? 'bg-[#28543e]/15 text-[#28543e] border-[#28543e]/30 dark:bg-[#bad6ae]/20 dark:text-[#bad6ae] dark:border-[#bad6ae]/30' : 'bg-transparent border-current/10 text-[#637067] dark:text-[#b2beb2] hover:bg-current/5' }}">
                @if ($fMeta['icon'])
                    <x-dynamic-component :component="$fMeta['icon']" class="size-3.5 shrink-0" />
                @endif
                <span>{{ $fMeta['label'] }}</span>
            </button>
        @endforeach
    </div>

    <!-- Label Chips -->
    @if (! empty($allLabels))
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="text-[#637067] font-medium mr-1">Label:</span>
            <button wire:click="$set('selectedLabel', '')" class="px-2.5 py-1 rounded-lg border {{ $selectedLabel === '' ? 'bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] border-[#28543e] dark:border-[#bad6ae]' : 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 text-[#637067] dark:text-[#b2beb2]' }}">
                Semua
            </button>
            @foreach ($allLabels as $lbl)
                <button wire:click="$set('selectedLabel', @js($lbl))" class="px-2.5 py-1 rounded-lg border {{ $selectedLabel === $lbl ? 'bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] border-[#28543e] dark:border-[#bad6ae]' : 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 text-[#637067] dark:text-[#b2beb2]' }}">
                    #{{ $lbl }}
                </button>
            @endforeach
        </div>
    @endif

    <!-- Notes Vault Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($notes as $note)
            @php
                $colorClasses = match ($note->color) {
                    'yellow' => 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60',
                    'green' => 'bg-emerald-50/70 dark:bg-[#bad6ae]/15 border-[#28543e]/20 dark:border-[#bad6ae]/25',
                    'blue' => 'bg-sky-50/80 dark:bg-sky-950/30 border-sky-200 dark:border-sky-800/60',
                    'pink' => 'bg-rose-50/80 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/60',
                    'purple' => 'bg-purple-50/80 dark:bg-purple-950/30 border-purple-200 dark:border-purple-800/60',
                    default => 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 ',
                };
                $mediaItems = $note->getMedia('attachments');
                $coverImage = $mediaItems->first(fn ($m) => str_starts_with((string) $m->mime_type, 'image/'));
                $videoCount = $mediaItems->filter(fn ($m) => str_starts_with((string) $m->mime_type, 'video/'))->count();
                $mapsCount = $note->links->where('kind', 'google_maps')->count();
                $linkCount = $note->links->count();
                $catColor = match ($note->category?->color) {
                    'emerald' => 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
                    'amber' => 'bg-amber-500/15 text-amber-800 dark:text-amber-300',
                    'sky' => 'bg-sky-500/15 text-sky-800 dark:text-sky-300',
                    'purple' => 'bg-purple-500/15 text-purple-800 dark:text-purple-300',
                    'rose' => 'bg-rose-500/15 text-rose-800 dark:text-rose-300',
                    'indigo' => 'bg-indigo-500/15 text-indigo-800 dark:text-indigo-300',
                    default => 'bg-current/10 text-[#637067] dark:text-[#b2beb2]',
                };
            @endphp
            <div class="rounded-2xl overflow-hidden border shadow-sm flex flex-col justify-between transition hover:shadow-md relative group {{ $colorClasses }}">
                @if ($coverImage)
                    <a href="{{ route('organizer.notes.edit', $note->id) }}" class="block h-36 w-full overflow-hidden bg-black/5">
                        <img src="{{ route('organizer.notes.media.show', $coverImage->id) }}" alt="{{ $coverImage->name }}" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-105" />
                    </a>
                @endif

                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <!-- Top bar: badges & actions -->
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="flex items-center gap-1 flex-wrap">
                                @if ($note->category)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $catColor }}">
                                        {{ $note->category->name }}
                                    </span>
                                @endif
                                @if ($note->is_private)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-[#ad3f45] dark:bg-rose-950/60 dark:text-rose-300">
                                        Privat
                                    </span>
                                @endif
                                @if ($note->is_pinned)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#28543e]/15 text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
                                        Disematkan
                                    </span>
                                @endif
                            </div>

                            <!-- Action controls -->
                            <div class="flex items-center text-[#637067] group-hover:opacity-100 opacity-85 sm:opacity-65 transition shrink-0">
                                @if ($view === 'active')
                                    <button type="button" wire:click="toggleFavorite('{{ $note->id }}')" aria-label="Favorit" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-amber-500/10">
                                        <x-heroicon-o-star class="size-4 {{ $note->is_favorite ? 'fill-amber-400 text-amber-500' : '' }}" />
                                    </button>
                                    <button type="button" wire:click="togglePin('{{ $note->id }}')" aria-label="Sematkan" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-[#28543e]/10 hover:text-[#28543e]">
                                        <x-heroicon-o-bookmark class="size-4 {{ $note->is_pinned ? 'fill-[#28543e] text-[#28543e] dark:fill-[#bad6ae] dark:text-[#bad6ae]' : '' }}" />
                                    </button>
                                    <button type="button" wire:click="archive('{{ $note->id }}')" aria-label="Arsipkan" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-amber-500/10 hover:text-[#87571f]">
                                        <x-heroicon-o-archive-box class="size-4" />
                                    </button>
                                    <button type="button" wire:click="delete('{{ $note->id }}')" aria-label="Hapus" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-rose-500/10 hover:text-[#ad3f45]">
                                        <x-heroicon-o-trash class="size-4" />
                                    </button>
                                @elseif ($view === 'archived')
                                    <button type="button" wire:click="unarchive('{{ $note->id }}')" aria-label="Pulihkan dari arsip" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-[#28543e]/10 hover:text-[#28543e]">
                                        <x-heroicon-o-arrow-up-tray class="size-4" />
                                    </button>
                                    <button type="button" wire:click="delete('{{ $note->id }}')" aria-label="Hapus" class="flex h-8 w-8 items-center justify-center rounded-lg hover:bg-rose-500/10 hover:text-[#ad3f45]">
                                        <x-heroicon-o-trash class="size-4" />
                                    </button>
                                @elseif ($view === 'trash')
                                    <button type="button" wire:click="restore('{{ $note->id }}')" class="px-2.5 py-1 text-xs font-semibold bg-[#28543e]/15 text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae] rounded-lg">
                                        Pulihkan
                                    </button>
                                    <button type="button" wire:click="forceDeleteNote('{{ $note->id }}')" wire:confirm="Yakin ingin menghapus catatan ini secara permanen?" class="ml-1 px-2.5 py-1 text-xs font-semibold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 rounded-lg">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Title -->
                        <a href="{{ route('organizer.notes.edit', $note->id) }}" class="block">
                            <h3 class="text-base font-bold text-[#263c32] dark:text-[#f3f1e8] hover:text-[#28543e] dark:hover:text-[#bad6ae]">
                                {{ $note->title ?: 'Tanpa Judul' }}
                            </h3>
                        </a>

                        <!-- Body / Items -->
                        @if ($note->type->value === 'text' && $note->body)
                            <div class="mt-2 text-[#637067] dark:text-[#b2beb2] line-clamp-4 prose dark:prose-invert max-w-none text-xs">
                                {!! Str::markdown($note->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                            </div>
                        @elseif ($note->type->value === 'checklist')
                            <div class="mt-2.5 space-y-1.5">
                                @foreach ($note->items->take(5) as $item)
                                    <div class="flex items-center gap-2 text-xs text-[#263c32] dark:text-[#b2beb2]">
                                        <input type="checkbox" wire:click="toggleItem('{{ $item->id }}')" {{ $item->is_done ? 'checked' : '' }} class="w-3.5 h-3.5 rounded text-[#28543e] border-current/15" />
                                        <span class="{{ $item->is_done ? 'line-through text-[#637067]' : '' }}">{{ $item->text }}</span>
                                    </div>
                                @endforeach
                                @if ($note->items->count() > 5)
                                    <span class="text-[11px] text-[#637067] italic block pt-1">+{{ $note->items->count() - 5 }} item lainnya</span>
                                @endif
                            </div>
                        @endif

                        <!-- Rich vault meta badges -->
                        @if ($mapsCount > 0 || $linkCount > 0 || $mediaItems->isNotEmpty() || ($note->reminder_enabled && $note->reminder_next_at))
                            <div class="mt-3 flex flex-wrap gap-1.5 text-[10px] font-semibold">
                                @if ($mapsCount > 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-800 dark:text-emerald-300"><x-heroicon-o-map-pin class="size-3" /> {{ $mapsCount }} Lokasi</span>
                                @endif
                                @if ($linkCount - $mapsCount > 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-800 dark:text-sky-300"><x-heroicon-o-link class="size-3" /> {{ $linkCount - $mapsCount }} Link</span>
                                @endif
                                @if ($mediaItems->isNotEmpty())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-current/10 text-[#263c32] dark:text-[#b2beb2]">
                                        @if ($videoCount > 0)
                                            <x-heroicon-o-film class="size-3" />
                                        @else
                                            <x-heroicon-o-photo class="size-3" />
                                        @endif
                                        {{ $mediaItems->count() }} Media
                                    </span>
                                @endif
                                @if ($note->reminder_enabled && $note->reminder_next_at)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-800 dark:text-purple-300">
                                        <x-heroicon-o-bell class="size-3" /> {{ $note->reminder_next_at->setTimezone($timezone)->translatedFormat('d M H:i') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Footer: Labels & Last Editor Metadata -->
                    <div class="mt-4 pt-3 border-t border-black/5 dark:border-white/5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#637067] dark:text-[#b2beb2]">
                        <div class="flex flex-wrap gap-1">
                            @if ($note->labels)
                                @foreach ($note->labels as $label)
                                    <span class="px-1.5 py-0.5 rounded bg-black/5 dark:bg-[#fffefa]/10">
                                        #{{ $label }}
                                    </span>
                                @endforeach
                            @endif
                        </div>
                        @php
                            $editorName = $note->lastEditor?->name ?? $note->creator?->name;
                            $updatedLocal = $note->updated_at?->setTimezone($timezone);
                        @endphp
                        <span title="{{ $updatedLocal ? $updatedLocal->translatedFormat('d M Y, H:i') : '' }}">
                            @if ($editorName)
                                {{ $editorName }}
                            @endif
                            @if ($updatedLocal)
                                · {{ $updatedLocal->diffForHumans() }}
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-[#fffefa] dark:bg-[#1f2c25] rounded-2xl p-12 text-center border border-current/10">
                <p class="text-[#637067] dark:text-[#b2beb2]">Tidak ada catatan pada filter ini.</p>
            </div>
        @endforelse
    </div>

    <!-- Category Management Modal -->
    @if ($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-[#fffefa] dark:bg-[#1f2c25] rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 border border-current/10">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-[#263c32] dark:text-[#f3f1e8]">Kelola Kategori Vault</h3>
                    <button type="button" wire:click="$set('showCategoryModal', false)" class="p-1.5 rounded-lg hover:bg-current/5 text-[#637067]" aria-label="Tutup">✕</button>
                </div>

                <form wire:submit.prevent="createCategory" class="flex gap-2 text-xs">
                    <input type="text" wire:model="newCategoryName" placeholder="Nama kategori baru..." class="flex-1 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" required />
                    <select wire:model="newCategoryColor" class="px-2 py-2 rounded-xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] text-[#263c32] dark:text-[#f3f1e8]">
                        <option value="emerald">Hijau</option>
                        <option value="amber">Kuning</option>
                        <option value="sky">Biru</option>
                        <option value="purple">Ungu</option>
                        <option value="rose">Merah</option>
                        <option value="indigo">Indigo</option>
                        <option value="slate">Abu</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] font-semibold">Tambah</button>
                </form>

                <div class="space-y-1.5 max-h-64 overflow-y-auto">
                    @foreach ($categories as $cat)
                        <div class="flex items-center justify-between rounded-xl border border-current/10 px-3 py-2 text-xs">
                            <span class="font-semibold text-[#263c32] dark:text-[#f3f1e8]">{{ $cat->name }} <span class="font-normal text-[#637067]">({{ $cat->notes_count }})</span></span>
                            <button type="button" wire:click="deleteCategory('{{ $cat->id }}')" wire:confirm="Hapus kategori ini? Catatan di dalamnya tetap aman tanpa kategori." class="text-[#ad3f45] dark:text-rose-300 hover:underline font-semibold">
                                Hapus
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
