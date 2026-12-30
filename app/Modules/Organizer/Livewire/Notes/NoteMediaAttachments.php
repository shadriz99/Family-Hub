<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Notes;

use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Models\Note;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class NoteMediaAttachments extends Component
{
    use WithFileUploads;

    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    private const VIDEO_EXTS = ['mp4', 'webm', 'mov'];
    private const DOC_EXTS = ['pdf'];

    #[Locked]
    public string $noteId = '';

    /** @var array<int, mixed> */
    public array $files = [];

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(string $noteId): void
    {
        $this->noteId = $noteId;
        $this->resolveNote();
    }

    public function updatedFiles(): void
    {
        if ($this->files !== []) {
            $this->upload();
        }
    }

    public function upload(): void
    {
        $this->statusMessage = null;
        $this->errorMessage = null;

        if ($this->files === []) {
            $this->errorMessage = 'Pilih minimal satu file foto, video, atau PDF.';

            return;
        }

        $note = $this->resolveNote();
        $allowedExts = array_merge(self::IMAGE_EXTS, self::VIDEO_EXTS, self::DOC_EXTS);
        $uploaded = 0;

        foreach ($this->files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                $this->errorMessage = 'Salah satu file tidak valid.';
                continue;
            }

            $guessedExt = strtolower((string) $file->guessExtension());
            $clientExt = strtolower($file->getClientOriginalExtension());
            $extension = in_array($guessedExt, $allowedExts, true) ? $guessedExt : $clientExt;

            if (! in_array($extension, $allowedExts, true)) {
                $this->errorMessage = 'Format tidak didukung. Gunakan JPG, PNG, WEBP, GIF, MP4, WEBM, MOV, atau PDF.';
                continue;
            }

            $isVideo = in_array($extension, self::VIDEO_EXTS, true);
            $maxBytes = $isVideo ? 25 * 1024 * 1024 : 10 * 1024 * 1024;
            $size = (int) ($file->getSize() ?: 0);

            if ($size <= 0 || $size > $maxBytes) {
                $this->errorMessage = $isVideo
                    ? 'Ukuran video maksimal 25 MB.'
                    : 'Ukuran gambar/PDF maksimal 10 MB.';
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false) {
                $this->errorMessage = 'File gagal dibaca dari penyimpanan sementara.';
                continue;
            }

            $rawBase = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanedBase = trim((string) preg_replace('/[^\pL\pN\s\-_]/u', '', $rawBase));
            $displayName = Str::limit($cleanedBase !== '' ? $cleanedBase : 'lampiran', 120, '');
            $slug = Str::slug($displayName) ?: 'lampiran';
            $safeFilename = $slug . '-' . Str::lower(Str::random(8)) . '.' . $extension;

            try {
                $note->addMedia($realPath)
                    ->usingFileName($safeFilename)
                    ->usingName($displayName)
                    ->toMediaCollection('attachments', 'note_media');
                $uploaded++;
            } catch (FileCannotBeAdded) {
                $this->errorMessage = 'File gagal disimpan: format MIME tidak didukung.';
                continue;
            }
        }

        $this->files = [];

        if ($uploaded > 0) {
            $this->statusMessage = "{$uploaded} lampiran berhasil diunggah.";
        }
    }

    public function deleteMedia(int $mediaId): void
    {
        $this->statusMessage = null;
        $this->errorMessage = null;

        $note = $this->resolveNote();

        /** @var Media|null $media */
        $media = $note->getMedia('attachments')->firstWhere('id', $mediaId);
        if ($media === null) {
            return;
        }

        $media->delete();
        $this->statusMessage = 'Lampiran dihapus.';
    }

    private function resolveNote(): Note
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        abort_if($household === null, 403);

        /** @var Note $note */
        $note = Note::query()
            ->with('media')
            ->where('household_id', $household->id)
            ->findOrFail($this->noteId);

        return $note;
    }

    public function render(): View
    {
        $note = $this->resolveNote();
        $all = $note->getMedia('attachments')->sortByDesc('id')->values();

        $images = $all->filter(static fn (Media $m): bool => str_starts_with((string) $m->mime_type, 'image/'))->values();
        $videos = $all->filter(static fn (Media $m): bool => str_starts_with((string) $m->mime_type, 'video/'))->values();
        $docs = $all->filter(static fn (Media $m): bool => ! str_starts_with((string) $m->mime_type, 'image/') && ! str_starts_with((string) $m->mime_type, 'video/'))->values();

        $imagePayload = $images->map(static fn (Media $m): array => [
            'id' => $m->id,
            'name' => $m->name,
            'url' => route('organizer.notes.media.show', $m->id),
            'size' => $m->human_readable_size,
        ])->all();

        return view('modules.organizer.notes.media-attachments', [
            'images' => $images,
            'videos' => $videos,
            'docs' => $docs,
            'imagePayload' => $imagePayload,
        ]);
    }
}
