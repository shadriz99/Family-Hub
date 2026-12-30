<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Http\Controllers;

use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Models\Note;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class NoteMediaController
{
    public function show(Media $media, HouseholdContext $context): BinaryFileResponse
    {
        $this->authorizeMedia($media, $context);

        $path = $media->getPath();
        abort_unless(is_file($path), 404);

        $safeFileName = str_replace(["\r", "\n", '"'], '', $media->file_name);

        return response()->file($path, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . addslashes($safeFileName) . '"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Media $media, HouseholdContext $context): RedirectResponse
    {
        $this->authorizeMedia($media, $context);

        $media->delete();

        return redirect()->back()->with('status', 'Lampiran catatan berhasil dihapus.');
    }

    private function authorizeMedia(Media $media, HouseholdContext $context): void
    {
        $household = $context->currentOrNull();
        abort_if($household === null, 403);

        abort_unless($media->disk === 'note_media', 404);

        $resolvedModelClass = Relation::getMorphedModel($media->model_type) ?? $media->model_type;
        if ($resolvedModelClass !== Note::class) {
            abort(404);
        }

        /** @var Note|null $note */
        $note = Note::withoutGlobalScopes()
            ->whereKey($media->model_id)
            ->first();

        if ($note === null || $note->trashed()) {
            abort(404);
        }

        abort_unless((string) $note->household_id === (string) $household->id, 403);

        if ($note->is_private && (string) $note->created_by !== (string) auth()->id()) {
            abort(403);
        }
    }
}
