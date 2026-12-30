<div class="max-w-3xl mx-auto pb-16 space-y-4">
    <h1 class="sr-only">Editor Catatan</h1>
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('organizer.notes.index') }}" class="min-h-[44px] inline-flex items-center text-sm font-semibold text-[#637067] dark:text-[#b2beb2] hover:text-[#263c32] dark:hover:text-white gap-1">
            ← Semua Catatan
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <span wire:loading wire:target="save,autosave,title,body,labelsInput,categoryId" class="text-xs text-amber-600 dark:text-amber-300">
                Menyimpan...
            </span>
            <span wire:loading.remove wire:target="save,autosave,title,body,labelsInput,categoryId" class="text-xs {{ $isSaved ? 'text-[#28543e] dark:text-[#bad6ae]' : 'text-amber-600 dark:text-amber-300' }}">
                @if ($isSaved && $wasAutosaved && $lastSavedAt)
                    Tersimpan otomatis {{ $lastSavedAt }}
                @elseif ($isSaved && $lastSavedAt)
                    Tersimpan {{ $lastSavedAt }}
                @elseif ($isSaved)
                    Tersimpan
                @else
                    Belum disimpan
                @endif
            </span>
            @if ($noteId)
                <button type="button" wire:click="convertToTask" class="min-h-[40px] px-3 py-2 text-xs font-semibold rounded-xl border border-current/15 text-[#263c32] dark:text-[#b2beb2] hover:bg-current/5">
                    → Tugas
                </button>
                <button type="button" wire:click="convertToEvent" class="min-h-[40px] px-3 py-2 text-xs font-semibold rounded-xl border border-current/15 text-[#263c32] dark:text-[#b2beb2] hover:bg-current/5">
                    → Acara
                </button>
            @endif
            <button type="button" wire:click="save" class="min-h-[40px] px-4 py-2 bg-[#28543e] hover:opacity-90 text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-xs font-semibold rounded-xl shadow-sm transition">
                Simpan
            </button>
        </div>
    </div>

    <!-- Starter Templates (New Note only) -->
    @if ($noteId === null)
        <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] px-4 py-3 text-xs">
            <span class="font-semibold text-[#637067] dark:text-[#b2beb2]">Template cepat:</span>
            <button type="button" wire:click="applyTemplate('place')" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-emerald-500/10 px-2.5 py-1.5 font-semibold text-[#28543e] dark:text-[#bad6ae] hover:bg-emerald-500/20">
                <x-heroicon-o-map-pin class="size-3.5 shrink-0" /> Tempat / Restoran
            </button>
            <button type="button" wire:click="applyTemplate('recipe')" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-amber-500/10 px-2.5 py-1.5 font-semibold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20">
                <x-heroicon-o-fire class="size-3.5 shrink-0" /> Resep
            </button>
            <button type="button" wire:click="applyTemplate('info')" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-sky-500/10 px-2.5 py-1.5 font-semibold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20">
                <x-heroicon-o-key class="size-3.5 shrink-0" /> Info Penting
            </button>
            <button type="button" wire:click="applyTemplate('wishlist')" class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-purple-500/10 px-2.5 py-1.5 font-semibold text-purple-800 dark:text-purple-300 hover:bg-purple-500/20">
                <x-heroicon-o-sparkles class="size-3.5 shrink-0" /> Wishlist
            </button>
        </div>
    @endif

    <!-- Note Canvas Card -->
    @php
        $canvasBg = match ($color) {
            'yellow' => 'bg-amber-50/70 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/50',
            'green' => 'bg-emerald-50/60 dark:bg-[#bad6ae]/15 border-[#28543e]/20 dark:border-[#bad6ae]/25',
            'blue' => 'bg-sky-50/70 dark:bg-sky-950/20 border-sky-200 dark:border-sky-800/50',
            'pink' => 'bg-rose-50/70 dark:bg-rose-950/20 border-rose-200 dark:border-rose-800/50',
            'purple' => 'bg-purple-50/70 dark:bg-purple-950/20 border-purple-200 dark:border-purple-800/50',
            default => 'bg-[#fffefa] dark:bg-[#1f2c25] border-current/10 ',
        };
    @endphp

    <div class="p-6 rounded-2xl border shadow-sm space-y-4 {{ $canvasBg }}">
        <!-- Options row: Type, Category, Color, Pin, Favorite, Private -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-black/5 dark:border-white/5 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <!-- Note Type -->
                <div class="flex items-center gap-1 bg-current/5 p-1 rounded-xl">
                    <button type="button" wire:click="$set('type', 'text')" class="min-h-[36px] px-3 py-1.5 rounded-lg {{ $type === 'text' ? 'bg-[#fffefa] dark:bg-current/10 font-semibold shadow-xs' : 'text-[#637067]' }}">
                        <x-heroicon-o-document-text class="mr-1 inline-block size-4 align-text-bottom" /> Teks
                    </button>
                    <button type="button" wire:click="$set('type', 'checklist')" class="min-h-[36px] px-3 py-1.5 rounded-lg {{ $type === 'checklist' ? 'bg-[#fffefa] dark:bg-current/10 font-semibold shadow-xs' : 'text-[#637067]' }}">
                        <x-heroicon-o-check-circle class="mr-1 inline-block size-4 align-text-bottom" /> Checklist
                    </button>
                </div>

                <!-- Category Dropdown -->
                <select wire:model.live="categoryId" aria-label="Kategori Catatan" class="px-2.5 py-1.5 rounded-xl bg-black/5 dark:bg-[#fffefa]/10 border border-black/10 dark:border-white/10 text-xs font-medium text-[#263c32] dark:text-[#f3f1e8]">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Color Palette -->
            <div class="flex items-center gap-1.5">
                @foreach (['default' => 'bg-[#fffefa] border-current/15', 'yellow' => 'bg-amber-200 border-amber-400', 'green' => 'bg-emerald-200 border-emerald-400', 'blue' => 'bg-sky-200 border-sky-400', 'pink' => 'bg-rose-200 border-rose-400', 'purple' => 'bg-purple-200 border-purple-400'] as $cKey => $cClass)
                    <button
                        type="button"
                        wire:click="$set('color', '{{ $cKey }}')"
                        class="w-5 h-5 rounded-full border {{ $cClass }} {{ $color === $cKey ? 'ring-2 ring-[#28543e] dark:ring-[#bad6ae] scale-110' : '' }}"
                        title="{{ ucfirst($cKey) }}"
                    ></button>
                @endforeach
            </div>

            <!-- Badges Toggle: Pin, Favorite & Private -->
            <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-1 cursor-pointer text-[#263c32] dark:text-[#b2beb2]">
                    <input type="checkbox" wire:model.live="is_pinned" class="w-4 h-4 rounded text-[#28543e] border-current/15" />
                    <span class="inline-flex items-center gap-1"><x-heroicon-o-bookmark class="size-3.5" /> Sematkan</span>
                </label>
                <label class="flex items-center gap-1 cursor-pointer text-amber-700 dark:text-amber-300">
                    <input type="checkbox" wire:model.live="is_favorite" class="w-4 h-4 rounded text-amber-500 border-current/15" />
                    <span class="inline-flex items-center gap-1"><x-heroicon-o-star class="size-3.5" /> Favorit</span>
                </label>
                @if ($canTogglePrivate)
                    <label class="flex items-center gap-1 cursor-pointer text-[#ad3f45] dark:text-[#ffafb1]">
                        <input type="checkbox" wire:model.live="is_private" class="w-4 h-4 rounded text-[#ad3f45] border-current/15" />
                        <span class="inline-flex items-center gap-1"><x-heroicon-o-lock-closed class="size-3.5" /> Privat</span>
                    </label>
                @endif
            </div>
        </div>

        <!-- Title -->
        <div>
            <input
                type="text"
                wire:model.live.debounce.1500ms="title"
                placeholder="Judul catatan..."
                class="w-full text-xl font-bold bg-transparent border-0 focus:outline-none placeholder-[#637067]/70 dark:placeholder-[#b2beb2]/70 text-[#263c32] dark:text-[#f3f1e8]"
            />
        </div>

        <!-- Body / Items Editor -->
        @if ($type === 'text')
            <div class="space-y-2">
                <div class="flex items-center justify-end">
                    <button
                        type="button"
                        wire:click="togglePreview"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold border border-current/15 {{ $showPreview ? 'bg-[#28543e]/15 text-[#28543e] dark:bg-[#bad6ae]/20 dark:text-[#bad6ae] border-[#28543e]/30 dark:border-[#bad6ae]/30' : 'text-[#637067] dark:text-[#b2beb2] hover:bg-current/5' }} transition"
                    >
                        @if ($showPreview)
                            <x-heroicon-o-pencil class="size-3.5" />
                            Mode Edit
                        @else
                            <x-heroicon-o-eye class="size-3.5" />
                            Pratinjau Markdown
                        @endif
                    </button>
                </div>

                @if ($showPreview)
                    <div class="min-h-[12rem] rounded-xl bg-black/[0.02] dark:bg-white/[0.03] p-4 border border-black/5 dark:border-white/10 prose prose-sm dark:prose-invert max-w-none text-[#263c32] dark:text-[#f3f1e8]">
                        @if (trim($body) !== '')
                            {!! \Illuminate\Support\Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                        @else
                            <p class="italic text-[#637067] dark:text-[#b2beb2]">Belum ada isi catatan untuk dipratinjau.</p>
                        @endif
                    </div>
                @else
                    <textarea
                        wire:model.live.debounce.1500ms="body"
                        rows="8"
                        placeholder="Mulai menulis catatan... (Mendukung Markdown: **tebal**, *miring*, - list, # judul)"
                        class="w-full bg-transparent border-0 focus:outline-none placeholder-[#637067]/70 dark:placeholder-[#b2beb2]/70 text-[#263c32] dark:text-[#f3f1e8] text-sm leading-relaxed resize-y"
                    ></textarea>
                @endif
            </div>
        @else
            <!-- Checklist Mode -->
            <div class="space-y-2 pt-1">
                <form wire:submit.prevent="addChecklistItem" class="flex items-center gap-2">
                    <input
                        type="text"
                        wire:model="newItemText"
                        placeholder="+ Ketik item baru lalu tekan Enter..."
                        class="flex-1 px-3 py-2 bg-black/5 dark:bg-[#fffefa]/5 border border-black/10 dark:border-white/10 rounded-xl text-sm focus:outline-none text-[#263c32] dark:text-[#f3f1e8]"
                    />
                    <button type="submit" wire:loading.attr="disabled" class="px-3.5 py-2 bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] text-xs font-semibold rounded-xl">
                        Tambah
                    </button>
                </form>

                <div class="space-y-1.5 pt-2">
                    @foreach ($items as $index => $item)
                        <div class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-black/5 dark:hover:bg-[#fffefa]/5 group">
                            <input
                                type="checkbox"
                                wire:model.live="items.{{ $index }}.is_done"
                                class="w-4 h-4 rounded text-[#28543e] border-current/15"
                            />
                            <input
                                type="text"
                                wire:model.live.debounce.1500ms="items.{{ $index }}.text"
                                class="flex-1 bg-transparent border-0 text-sm focus:outline-none {{ !empty($item['is_done']) ? 'line-through text-[#637067]' : 'text-[#263c32] dark:text-[#f3f1e8]' }}"
                            />
                            <button type="button" wire:click="removeChecklistItem({{ $index }})" aria-label="Hapus item checklist" class="opacity-100 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 text-[#637067] hover:text-rose-500 text-xs p-1.5 transition-opacity">
                                <x-heroicon-o-x-mark class="size-4" />
                            </button>
                        </div>
                    @endforeach
                </div>

                @if (collect($items)->contains('is_done', true))
                    <div class="pt-2 text-right">
                        <button type="button" wire:click="clearCompletedItems" class="text-xs text-[#ad3f45] dark:text-[#ffafb1] hover:underline">
                            Hapus item yang dicentang
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <!-- Labels Input -->
        <div class="pt-3 border-t border-black/5 dark:border-white/5">
            <label class="block text-xs font-medium text-[#637067] dark:text-[#b2beb2] mb-1">
                Label tambahan (pisahkan dengan koma, maks 5):
            </label>
            <input
                type="text"
                wire:model.live.debounce.1500ms="labelsInput"
                placeholder="cth: bandung, keluarga, penting"
                class="w-full px-3 py-1.5 bg-black/5 dark:bg-[#fffefa]/5 border border-black/10 dark:border-white/10 rounded-xl text-xs focus:outline-none text-[#263c32] dark:text-[#f3f1e8]"
            />
        </div>
    </div>

    <!-- Info Cepat (Key-Value + Copy & Mask) -->
    <div class="rounded-2xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] p-5 shadow-sm space-y-3">
        <div>
            <h3 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">Info Cepat (Salin 1-Klik)</h3>
            <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">Simpan password Wi-Fi, PIN, no. telepon, nomor rekening, atau info singkat lain.</p>
        </div>

        @if (! empty($quickFields))
            <div class="space-y-2">
                @foreach ($quickFields as $idx => $field)
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 rounded-xl border border-current/10 bg-current/[0.03] p-2 text-xs" x-data="{ revealed: false, copied: false }">
                        <input type="text" wire:model.live.debounce.1000ms="quickFields.{{ $idx }}.label" placeholder="Label" class="w-full sm:w-36 px-2 py-1 rounded-lg bg-transparent font-semibold text-[#263c32] dark:text-[#f3f1e8] border border-current/10" />
                        <input
                            x-bind:type="{{ !empty($field['sensitive']) ? 'true' : 'false' }} && !revealed ? 'password' : 'text'"
                            wire:model.live.debounce.1000ms="quickFields.{{ $idx }}.value"
                            placeholder="Nilai..."
                            class="flex-1 min-w-0 px-2 py-1 rounded-lg bg-transparent font-mono text-[#263c32] dark:text-[#f3f1e8] border border-current/10"
                        />
                        <div class="flex items-center gap-1 shrink-0">
                            @if (!empty($field['sensitive']))
                                <button type="button" x-on:click="revealed = !revealed" class="px-2 py-1 rounded-lg border border-current/10 text-[#637067] hover:bg-current/5" title="Tampilkan / Sembunyikan">
                                    <span x-show="!revealed">👁</span>
                                    <span x-show="revealed" x-cloak>🙈</span>
                                </button>
                            @endif
                            <button type="button" wire:click="toggleQuickFieldSensitive({{ $idx }})" class="px-2 py-1 rounded-lg border border-current/10 text-[#637067] hover:bg-current/5" title="Tandai sensitif / samarkan">
                                {{ !empty($field['sensitive']) ? '🔒' : '🔓' }}
                            </button>
                            <button
                                type="button"
                                x-on:click="navigator.clipboard.writeText(@js($field['value'])).then(() => { copied = true; setTimeout(() => copied = false, 1500); })"
                                class="px-2.5 py-1 rounded-lg bg-[#28543e]/10 text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae] font-semibold"
                            >
                                <span x-show="!copied">Salin</span>
                                <span x-show="copied" x-cloak>✓</span>
                            </button>
                            <button type="button" wire:click="removeQuickField({{ $idx }})" class="p-1 text-[#637067] hover:text-rose-500" aria-label="Hapus info cepat">
                                <x-heroicon-o-x-mark class="size-4" />
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <form wire:submit.prevent="addQuickField" class="flex flex-col sm:flex-row gap-2 text-xs">
            <input type="text" wire:model="newFieldLabel" placeholder="Label (cth: Wi-Fi)" class="sm:w-40 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
            <input type="text" wire:model="newFieldValue" placeholder="Nilai..." class="flex-1 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
            <label class="inline-flex items-center gap-1 px-2 text-[#637067] cursor-pointer">
                <input type="checkbox" wire:model="newFieldSensitive" class="rounded border-current/20" />
                <span>Samarkan</span>
            </label>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] font-semibold">
                + Tambah
            </button>
        </form>
    </div>

    <!-- Links & Google Maps Locations -->
    <div class="rounded-2xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] p-5 shadow-sm space-y-3">
        <div>
            <h3 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">Link & Lokasi Google Maps</h3>
            <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">Tempel link Google Maps, YouTube, Instagram, TikTok, Marketplace, atau website apa saja.</p>
        </div>

        @if (! empty($links))
            <div class="space-y-2">
                @foreach ($links as $lnk)
                    @php
                        $isMaps = $lnk['kind'] === 'google_maps';
                        $badge = match ($lnk['kind']) {
                            'google_maps' => ['label' => 'Google Maps', 'cls' => 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300'],
                            'youtube' => ['label' => 'YouTube', 'cls' => 'bg-red-500/15 text-red-700 dark:text-red-300'],
                            'instagram' => ['label' => 'Instagram', 'cls' => 'bg-pink-500/15 text-pink-700 dark:text-pink-300'],
                            'tiktok' => ['label' => 'TikTok', 'cls' => 'bg-slate-500/15 text-slate-800 dark:text-slate-200'],
                            'marketplace' => ['label' => 'Marketplace', 'cls' => 'bg-amber-500/15 text-amber-800 dark:text-amber-300'],
                            'whatsapp' => ['label' => 'WhatsApp', 'cls' => 'bg-green-500/15 text-green-800 dark:text-green-300'],
                            default => ['label' => 'Web', 'cls' => 'bg-sky-500/15 text-sky-800 dark:text-sky-300'],
                        };
                    @endphp
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-xl border border-current/10 bg-current/[0.03] p-3 text-xs">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                <a href="{{ $lnk['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#263c32] dark:text-[#f3f1e8] hover:underline truncate">
                                    {{ $lnk['title'] ?: $lnk['url'] }}
                                </a>
                            </div>
                            @if ($lnk['description'])
                                <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">{{ $lnk['description'] }}</p>
                            @endif
                            @if ($isMaps && $lnk['latitude'] !== null && $lnk['longitude'] !== null)
                                <p class="text-[10px] font-mono text-[#637067]">📍 {{ $lnk['latitude'] }}, {{ $lnk['longitude'] }}</p>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ $lnk['url'] }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg bg-[#28543e]/10 text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae] font-semibold">
                                {{ $isMaps ? 'Buka Maps ↗' : 'Buka ↗' }}
                            </a>
                            <button type="button" wire:click="removeLink('{{ $lnk['id'] }}')" class="p-1.5 text-[#637067] hover:text-rose-500" aria-label="Hapus link">
                                <x-heroicon-o-trash class="size-4" />
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <form wire:submit.prevent="addLink" class="space-y-2 text-xs">
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="url" wire:model="newLinkUrl" placeholder="https://maps.app.goo.gl/... atau link lain" class="flex-1 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" required />
                <input type="text" wire:model="newLinkTitle" placeholder="Judul (opsional)" class="sm:w-48 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <input type="text" wire:model="newLinkDescription" placeholder="Catatan singkat untuk link ini (opsional)" class="flex-1 px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
                <label class="inline-flex items-center gap-1.5 text-[#637067] cursor-pointer shrink-0">
                    <input type="checkbox" wire:model="fetchLinkTitle" class="rounded border-current/20" />
                    <span>Ambil judul otomatis</span>
                </label>
                <button type="submit" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-xl bg-[#28543e] text-white dark:bg-[#bad6ae] dark:text-[#151f1b] font-semibold shrink-0">
                    + Simpan Link
                </button>
            </div>
            @if ($linkError)
                <p class="text-[11px] font-medium text-[#ad3f45] dark:text-rose-300">{{ $linkError }}</p>
            @endif
        </form>
    </div>

    <!-- Media Vault (Photos, Videos, PDFs) -->
    <div class="rounded-2xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] p-5 shadow-sm">
        @if ($noteId)
            <livewire:organizer.notes.media-attachments :note-id="$noteId" :key="'note-media-' . $noteId" />
        @else
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">Foto, Video & Dokumen</h3>
                    <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">Simpan draft terlebih dahulu untuk mengunggah foto, video (maks 25 MB), atau PDF.</p>
                </div>
                <button type="button" wire:click="save" class="px-3.5 py-2 rounded-xl bg-current/10 text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8] hover:bg-current/15">
                    Simpan Draft &amp; Unggah Media
                </button>
            </div>
        @endif
    </div>

    <!-- Regular Reminder Panel -->
    <div class="rounded-2xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">Pengingat Rutin</h3>
                <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">Kirim notifikasi otomatis (Telegram, Push, &amp; In-App) dan tampilkan di Kalender Keluarga.</p>
            </div>
            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]">
                <input type="checkbox" wire:model.live="reminder_enabled" class="w-4 h-4 rounded text-[#28543e] border-current/20" />
                <span>Aktif</span>
            </label>
        </div>

        @if ($reminder_enabled)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2 text-xs">
                <div>
                    <label class="block text-[#637067] mb-1">Tanggal Mulai</label>
                    <input type="date" wire:model.live="reminder_date" class="w-full px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
                </div>
                <div>
                    <label class="block text-[#637067] mb-1">Jam</label>
                    <input type="time" wire:model.live="reminder_time" class="w-full px-3 py-2 rounded-xl border border-current/10 bg-transparent text-[#263c32] dark:text-[#f3f1e8]" />
                </div>
                <div>
                    <label class="block text-[#637067] mb-1">Pengulangan</label>
                    <select wire:model.live="reminder_rrule" class="w-full px-3 py-2 rounded-xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] text-[#263c32] dark:text-[#f3f1e8]">
                        <option value="">Sekali saja</option>
                        <option value="FREQ=DAILY">Setiap Hari</option>
                        <option value="FREQ=WEEKLY">Setiap Minggu</option>
                        <option value="FREQ=WEEKLY;INTERVAL=2">Setiap 2 Minggu</option>
                        <option value="FREQ=MONTHLY">Setiap Bulan</option>
                        <option value="FREQ=MONTHLY;INTERVAL=3">Setiap 3 Bulan</option>
                        <option value="FREQ=YEARLY">Setiap Tahun</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[#637067] mb-1">Penerima</label>
                    <select wire:model.live="reminder_audience" @disabled($is_private) class="w-full px-3 py-2 rounded-xl border border-current/10 bg-[#fffefa] dark:bg-[#1f2c25] text-[#263c32] dark:text-[#f3f1e8] disabled:opacity-60">
                        <option value="household">Semua Anggota</option>
                        <option value="creator">Hanya Saya</option>
                    </select>
                </div>
            </div>
        @endif
    </div>

    <!-- Concurrency / Conflict Resolution Dialog -->
    @if ($showConflictDialog)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-[#fffefa] dark:bg-[#1f2c25] rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 border border-current/10">
                <div class="flex items-center gap-2 text-[#87571f]">
                    <x-heroicon-o-exclamation-triangle class="size-5 text-[#87571f] dark:text-[#edc48b]" />
                    <h3 class="text-lg font-bold">Konflik Perubahan Catatan</h3>
                </div>
                <p class="text-sm text-[#637067] dark:text-[#b2beb2]">
                    Catatan ini baru saja diubah oleh <strong>{{ $conflictEditorName }}</strong> ({{ $conflictUpdatedAt }}).
                </p>

                @if ($serverBody)
                    <div class="p-3 bg-current/5 dark:bg-[#1f2c25] rounded-xl text-xs max-h-40 overflow-y-auto border border-current/10">
                        <span class="font-semibold block mb-1 text-[#637067]">Versi terkini di server:</span>
                        <div class="whitespace-pre-line text-[#263c32] dark:text-[#b2beb2]">{{ $serverBody }}</div>
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="saveAsCopy" class="w-full sm:w-auto px-4 py-2 text-xs font-semibold text-[#263c32] dark:text-[#b2beb2] bg-current/5 rounded-xl hover:bg-current/10">
                        Simpan Sebagai Salinan
                    </button>
                    <button type="button" wire:click="overwriteConflict" class="w-full sm:w-auto px-4 py-2 text-xs font-semibold text-white bg-[#ad3f45] dark:bg-[#ffafb1] dark:text-[#151f1b] hover:bg-rose-700 rounded-xl">
                        Timpa dengan Versi Saya
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
