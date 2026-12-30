<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Models\Issue;
use App\Modules\Asset\Models\ServiceRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MediaAttachments extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $modelType = '';

    #[Locked]
    public string $modelId = '';

    public string $title = 'Lampiran & Dokumen';

    public ?string $description = null;

    /** @var TemporaryUploadedFile|UploadedFile|null */
    public mixed $file = null;

    public ?string $statusMessage = null;

    public function mount(
        string $modelType,
        string $modelId,
        ?string $title = null,
        ?string $description = null,
    ): void {
        abort_unless(in_array($modelType, ['asset', 'document', 'service', 'issue'], true), 404);

        $this->modelType = $modelType;
        $this->modelId = $modelId;

        if ($title !== null && $title !== '') {
            $this->title = $title;
        }

        if ($description !== null && $description !== '') {
            $this->description = $description;
        }

        $this->resolveModel();
    }

    public function upload(): void
    {
        $this->statusMessage = null;

        $this->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
        ], [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.file' => 'Lampiran harus berupa file yang valid.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.mimes' => 'Format file harus JPG, PNG, WEBP, atau PDF.',
        ]);

        if (! $this->file instanceof UploadedFile) {
            $this->addError('file', 'Lampiran tidak valid.');

            return;
        }

        $model = $this->resolveModel();

        $originalName = $this->file->getClientOriginalName();
        $rawBase = pathinfo($originalName, PATHINFO_FILENAME);
        $cleanedBase = trim((string) preg_replace('/[^\pL\pN\s\-_]/u', '', $rawBase));
        $originalBaseName = Str::limit($cleanedBase !== '' ? $cleanedBase : 'lampiran', 120, '');

        $guessedExt = strtolower((string) $this->file->guessExtension());
        $clientExt = strtolower($this->file->getClientOriginalExtension());
        $extension = in_array($guessedExt, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)
            ? $guessedExt
            : $clientExt;

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
            $this->addError('file', 'Format file harus JPG, PNG, WEBP, atau PDF.');

            return;
        }

        $safeSlug = Str::slug($originalBaseName);
        if ($safeSlug === '') {
            $safeSlug = 'lampiran';
        }

        $safeFilename = $safeSlug . '-' . Str::lower(Str::random(8)) . '.' . $extension;
        $realPath = $this->file->getRealPath();

        if ($realPath === false) {
            $this->addError('file', 'File tidak dapat dibaca.');

            return;
        }

        try {
            $model->addMedia($realPath)
                ->usingFileName($safeFilename)
                ->usingName($originalBaseName)
                ->toMediaCollection('attachments', 'asset_media');
        } catch (FileCannotBeAdded $e) {
            $this->addError('file', 'File gagal diunggah: format atau ukuran tidak didukung.');

            return;
        }

        $this->reset('file');
        $this->statusMessage = 'Lampiran berhasil diunggah.';
    }

    public function deleteMedia(int $mediaId): void
    {
        $this->statusMessage = null;

        $model = $this->resolveModel();

        /** @var Media|null $media */
        $media = $model->getMedia('attachments')->firstWhere('id', $mediaId);
        if ($media === null) {
            return;
        }

        $media->delete();
        $this->statusMessage = 'Lampiran berhasil dihapus.';
    }

    private function resolveModel(): Asset|AssetDocument|ServiceRecord|Issue
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        abort_if($household === null, 403);

        return match ($this->modelType) {
            'asset' => Asset::query()->with('media')->where('household_id', $household->id)->findOrFail($this->modelId),
            'document' => AssetDocument::query()->with('media')->where('household_id', $household->id)->findOrFail($this->modelId),
            'service' => ServiceRecord::query()->with('media')->where('household_id', $household->id)->findOrFail($this->modelId),
            'issue' => Issue::query()->with('media')->where('household_id', $household->id)->findOrFail($this->modelId),
            default => abort(404),
        };
    }

    public function render(): View
    {
        $model = $this->resolveModel();
        $attachments = $model->getMedia('attachments')->sortByDesc('id')->values();

        return view('modules.asset.media-attachments', [
            'attachments' => $attachments,
        ]);
    }
}
