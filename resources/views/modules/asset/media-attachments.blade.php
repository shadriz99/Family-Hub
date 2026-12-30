<div class="rounded-2xl border border-current/10 bg-[#fffefa] p-5 shadow-xs dark:bg-[#1f2c25]">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">{{ $title }}</h2>
                <span class="rounded-full bg-current/5 px-2 py-0.5 text-[11px] font-medium text-[#637067] dark:text-[#b2beb2]">
                    {{ $attachments->count() }}
                </span>
            </div>
            @if($description)
                <p class="mt-0.5 text-xs text-[#637067] dark:text-[#b2beb2]">{{ $description }}</p>
            @endif
        </div>
        <span class="inline-flex items-center gap-1 rounded-lg bg-[#28543e]/10 px-2 py-0.5 text-[11px] font-medium text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
            <x-heroicon-o-lock-closed class="size-3" /> Privat
        </span>
    </div>

    @if($statusMessage)
        <div class="mb-4 rounded-xl border border-[#28543e]/20 bg-[#28543e]/10 px-3 py-2 text-xs font-medium text-[#28543e] dark:border-[#bad6ae]/25 dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">
            {{ $statusMessage }}
        </div>
    @endif

    {{-- Upload Form --}}
    <form wire:submit="upload" class="mb-4 rounded-xl border border-dashed border-current/15 bg-current/5 p-3.5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 flex-1">
                <input
                    type="file"
                    wire:model="file"
                    accept="image/jpeg,image/png,image/webp,application/pdf"
                    class="block w-full text-xs text-[#637067] file:mr-3 file:rounded-lg file:border-0 file:bg-[#28543e]/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#28543e] hover:file:bg-[#28543e]/20 dark:text-[#b2beb2] dark:file:bg-[#bad6ae]/15 dark:file:text-[#bad6ae]"
                />
                <p class="mt-1 text-[11px] text-[#637067]">Format: JPG, PNG, WEBP, atau PDF (maks. 10 MB).</p>
                <div wire:loading wire:target="file" class="mt-1 text-[11px] font-medium text-[#28543e] dark:text-[#bad6ae]">
                    Memuat file...
                </div>
                @error('file')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="file,upload"
                x-bind:disabled="$store.network?.isOffline"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#28543e] px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:opacity-90 disabled:opacity-50 dark:bg-[#bad6ae] dark:text-[#151f1b]"
            >
                <x-heroicon-o-arrow-up-tray class="size-3.5" />
                <span wire:loading.remove wire:target="upload">Unggah</span>
                <span wire:loading wire:target="upload">Mengunggah...</span>
            </button>
        </div>
    </form>

    {{-- Gallery / List --}}
    @if($attachments->isEmpty())
        <div class="rounded-xl border border-dashed border-current/15 p-6 text-center">
            <p class="text-xs text-[#637067]">Belum ada lampiran tersimpan.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($attachments as $media)
                @php
                    $isImage = str_starts_with((string) $media->mime_type, 'image/');
                    $mediaUrl = route('assets.media.show', $media->id);
                @endphp
                <div class="overflow-hidden rounded-xl border border-current/10 bg-[#fffefa] dark:bg-[#151f1b]/50" wire:key="media-item-{{ $media->id }}">
                    @if($isImage)
                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="block bg-current/5">
                            <img
                                src="{{ $mediaUrl }}"
                                alt="{{ $media->name }}"
                                loading="lazy"
                                class="h-36 w-full object-cover transition hover:opacity-95"
                            />
                        </a>
                    @else
                        <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="flex h-36 flex-col items-center justify-center gap-2 bg-current/5 px-4 text-center transition hover:bg-current/10">
                            <x-heroicon-o-document-text class="size-10 text-[#ad3f45] dark:text-[#ffafb1]" />
                            <span class="rounded-md bg-rose-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-[#ad3f45] dark:text-[#ffafb1]">
                                PDF
                            </span>
                        </a>
                    @endif

                    <div class="p-3">
                        <p class="truncate text-xs font-semibold text-[#263c32] dark:text-[#f3f1e8]" title="{{ $media->name }}">
                            {{ $media->name }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#637067]">
                            {{ $media->human_readable_size }}
                        </p>

                        <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-current/10 pt-2">
                            <a
                                href="{{ $mediaUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#28543e] hover:underline dark:text-[#bad6ae]"
                            >
                                <x-heroicon-o-arrow-top-right-on-square class="size-3.5" />
                                Buka
                            </a>

                            <button
                                type="button"
                                wire:click="deleteMedia({{ $media->id }})"
                                wire:confirm="Hapus lampiran ini secara permanen?"
                                class="inline-flex items-center gap-1 text-[11px] font-medium text-rose-500 hover:text-[#ad3f45] dark:text-[#ffafb1]"
                            >
                                <x-heroicon-o-trash class="size-3.5" />
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
