<?php

declare(strict_types=1);

namespace App\Modules\Asset\Http\Controllers;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Models\Issue;
use App\Modules\Asset\Models\ServiceRecord;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AssetMediaController
{
    /**
     * @var list<class-string<Asset|AssetDocument|ServiceRecord|Issue>>
     */
    private const ALLOWED_MODELS = [
        Asset::class,
        AssetDocument::class,
        ServiceRecord::class,
        Issue::class,
    ];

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

        return redirect()->back()->with('status', 'Lampiran berhasil dihapus.');
    }

    private function authorizeMedia(Media $media, HouseholdContext $context): void
    {
        $household = $context->currentOrNull();
        abort_if($household === null, 403);

        abort_unless($media->disk === 'asset_media', 404);

        $resolvedModelClass = Relation::getMorphedModel($media->model_type) ?? $media->model_type;
        if (! in_array($resolvedModelClass, self::ALLOWED_MODELS, true)) {
            abort(404);
        }

        /** @var class-string<Asset|AssetDocument|ServiceRecord|Issue> $resolvedModelClass */
        $model = $resolvedModelClass::withoutGlobalScopes()
            ->whereKey($media->model_id)
            ->first();

        if ($model === null) {
            abort(404);
        }

        abort_unless((string) $model->household_id === (string) $household->id, 403);

        if ($model->trashed()) {
            abort(404);
        }
    }
}
