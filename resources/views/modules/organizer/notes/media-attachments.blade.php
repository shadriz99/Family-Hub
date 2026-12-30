<div
    class="space-y-4"
    x-data="{
        lightboxOpen: false,
        lightboxIndex: 0,
        images: @js($imagePayload),
        uploading: false,
        progress: 0,
        openLightbox(index) {
            this.lightboxIndex = index;
            this.lightboxOpen = true;
        },
        nextImage() {
            if (this.images.length > 0) this.lightboxIndex = (this.lightboxIndex + 1) % this.images.length;
        },
        prevImage() {
            if (this.images.length > 0) this.lightboxIndex = (this.lightboxIndex - 1 + this.images.length) % this.images.length;
        }
    }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-finish="uploading = false; progress = 100"
    x-on:livewire-upload-error="uploading = false"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-semibold text-[#263c32] dark:text-[#f3f1e8]">Foto, Video & Dokumen</h3>
            <p class="text-[11px] text-[#637067] dark:text-[#b2beb2]">Gambar & PDF maks 10 MB · Video (MP4/WEBM/MOV) maks 25 MB. Tersimpan privat di server rumah.</p>
        </div>

        <label class="inline-flex min-h-[40px] cursor-pointer items-center gap-1.5 rounded-xl bg-[#28543e] px-3.5 py-2 text-xs font-semibold text-white hover:opacity-90 dark:bg-[#bad6ae] dark:text-[#151f1b]">
            <x-heroicon-o-arrow-up-tray class="size-4" />
            <span>Unggah Media</span>
            <input
                type="file"
                wire:model="files"
                multiple
                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime,application/pdf"
                class="sr-only"
            />
        </label>
    </div>

    <div x-show="uploading" x-cloak class="space-y-1">
        <div class="flex items-center justify-between text-[11px] text-[#637067]">
            <span>Mengunggah lampiran...</span>
            <span x-text="progress + '%'"></span>
        </div>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-current/10">
            <div class="h-full bg-[#28543e] dark:bg-[#bad6ae] transition-all" :style="`width: ${progress}%`"></div>
        </div>
    </div>

    @if ($statusMessage)
        <p class="rounded-xl bg-[#28543e]/10 px-3 py-2 text-xs font-medium text-[#28543e] dark:bg-[#bad6ae]/15 dark:text-[#bad6ae]">{{ $statusMessage }}</p>
    @endif

    @if ($errorMessage)
        <p class="rounded-xl bg-rose-500/10 px-3 py-2 text-xs font-medium text-[#ad3f45] dark:text-rose-300">{{ $errorMessage }}</p>
    @endif

    @if ($images->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
            @foreach ($images as $idx => $img)
                <div class="group relative overflow-hidden rounded-xl border border-current/10 bg-black/5 aspect-square">
                    <button type="button" x-on:click="openLightbox({{ $idx }})" class="h-full w-full block focus:outline-none">
                        <img
                            src="{{ route('organizer.notes.media.show', $img->id) }}"
                            alt="{{ $img->name }}"
                            loading="lazy"
                            class="h-full w-full object-cover transition group-hover:scale-105"
                        />
                    </button>
                    <button
                        type="button"
                        wire:click="deleteMedia({{ $img->id }})"
                        wire:confirm="Hapus foto ini?"
                        aria-label="Hapus foto"
                        class="absolute top-1.5 right-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white opacity-90 hover:bg-rose-600 transition"
                    >
                        <x-heroicon-o-x-mark class="size-4" />
                    </button>
                    <span class="absolute bottom-1 left-1.5 right-1.5 truncate rounded bg-black/55 px-1.5 py-0.5 text-[10px] text-white">
                        {{ $img->name }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    @if ($videos->isNotEmpty())
        <div class="space-y-2.5">
            @foreach ($videos as $vid)
                <div class="overflow-hidden rounded-xl border border-current/10 bg-black/5 p-2.5 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="truncate font-semibold text-[#263c32] dark:text-[#f3f1e8]">🎬 {{ $vid->name }}</span>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="text-[11px] text-[#637067]">{{ $vid->human_readable_size }}</span>
                            <button
                                type="button"
                                wire:click="deleteMedia({{ $vid->id }})"
                                wire:confirm="Hapus video ini?"
                                class="text-[#ad3f45] dark:text-rose-300 hover:underline text-[11px] font-semibold"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                    <video
                        controls
                        preload="metadata"
                        playsinline
                        class="w-full max-h-80 rounded-lg bg-black"
                        src="{{ route('organizer.notes.media.show', $vid->id) }}"
                    ></video>
                </div>
            @endforeach
        </div>
    @endif

    @if ($docs->isNotEmpty())
        <div class="space-y-1.5">
            @foreach ($docs as $doc)
                <div class="flex items-center justify-between gap-3 rounded-xl border border-current/10 bg-current/[0.03] px-3 py-2 text-xs">
                    <a
                        href="{{ route('organizer.notes.media.show', $doc->id) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex min-w-0 items-center gap-2 font-medium text-[#28543e] dark:text-[#bad6ae] hover:underline"
                    >
                        <x-heroicon-o-document-text class="size-4 shrink-0" />
                        <span class="truncate">{{ $doc->name }}</span>
                        <span class="shrink-0 text-[11px] text-[#637067]">({{ $doc->human_readable_size }})</span>
                    </a>
                    <button
                        type="button"
                        wire:click="deleteMedia({{ $doc->id }})"
                        wire:confirm="Hapus dokumen ini?"
                        class="shrink-0 text-[11px] font-semibold text-[#ad3f45] dark:text-rose-300 hover:underline"
                    >
                        Hapus
                    </button>
                </div>
            @endforeach
        </div>
    @endif

    @if ($images->isEmpty() && $videos->isEmpty() && $docs->isEmpty())
        <p class="rounded-xl border border-dashed border-current/15 px-4 py-5 text-center text-xs text-[#637067]">
            Belum ada foto, video, atau dokumen yang dilampirkan.
        </p>
    @endif

    <!-- Photo Lightbox Modal -->
    <div
        x-show="lightboxOpen"
        x-cloak
        x-on:keydown.escape.window="lightboxOpen = false"
        x-on:keydown.arrow-right.window="if (lightboxOpen) nextImage()"
        x-on:keydown.arrow-left.window="if (lightboxOpen) prevImage()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
    >
        <button type="button" x-on:click="lightboxOpen = false" class="absolute top-4 right-4 rounded-full bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Tutup lightbox">
            <x-heroicon-o-x-mark class="size-6" />
        </button>

        <template x-if="images.length > 1">
            <button type="button" x-on:click="prevImage()" class="absolute left-3 rounded-full bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Foto sebelumnya">
                <x-heroicon-o-chevron-left class="size-6" />
            </button>
        </template>

        <div class="max-w-4xl max-h-[85vh] flex flex-col items-center gap-3">
            <img
                :src="images[lightboxIndex]?.url"
                :alt="images[lightboxIndex]?.name"
                class="max-h-[75vh] max-w-full rounded-xl object-contain"
            />
            <div class="flex items-center gap-3 text-xs text-white/90">
                <span x-text="images[lightboxIndex]?.name"></span>
                <span class="opacity-60" x-text="images[lightboxIndex]?.size"></span>
                <a :href="images[lightboxIndex]?.url" target="_blank" rel="noopener noreferrer" class="underline hover:text-white">
                    Buka asli
                </a>
            </div>
        </div>

        <template x-if="images.length > 1">
            <button type="button" x-on:click="nextImage()" class="absolute right-3 rounded-full bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Foto berikutnya">
                <x-heroicon-o-chevron-right class="size-6" />
            </button>
        </template>
    </div>
</div>
