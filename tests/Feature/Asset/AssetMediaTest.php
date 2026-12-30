<?php

declare(strict_types=1);

use App\Core\Actions\CreateHousehold;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Enums\DocumentType;
use App\Modules\Asset\Livewire\MediaAttachments;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetCategory;
use App\Modules\Asset\Models\AssetDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('modules.asset', true);
    Storage::fake('asset_media');

    $this->ownerA = User::create([
        'name' => 'Owner A',
        'email' => 'ownera@assetmedia.test',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);
    $this->householdA = app(CreateHousehold::class)->handle($this->ownerA, 'Keluarga A', 1, 'Asia/Jakarta');
    $this->householdA->forceFill(['onboarded_at' => now()])->save();

    $this->ownerB = User::create([
        'name' => 'Owner B',
        'email' => 'ownerb@assetmedia.test',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);
    $this->householdB = app(CreateHousehold::class)->handle($this->ownerB, 'Keluarga B', 1, 'Asia/Jakarta');
    $this->householdB->forceFill(['onboarded_at' => now()])->save();

    app(HouseholdContext::class)->use($this->householdA);

    $category = AssetCategory::query()->where('household_id', $this->householdA->id)->firstOrFail();

    $this->asset = Asset::create([
        'household_id' => $this->householdA->id,
        'category_id' => $category->id,
        'name' => 'Honda Vario 160',
        'status' => AssetStatus::Active,
        'created_by' => $this->ownerA->id,
    ]);

    $this->doc = AssetDocument::create([
        'household_id' => $this->householdA->id,
        'asset_id' => $this->asset->id,
        'type' => DocumentType::VehicleRegistration5y,
        'title' => 'STNK Vario 2026',
        'status' => DocumentStatus::Active,
        'created_by' => $this->ownerA->id,
    ]);
});

it('uploads private asset and document attachments, streams them to same household, and blocks cross-household access', function (): void {
    $this->actingAs($this->ownerA);
    app(HouseholdContext::class)->use($this->householdA);

    $jpg = UploadedFile::fake()->image('vario-front.jpg', 400, 300);

    Livewire::test(MediaAttachments::class, [
        'modelType' => 'asset',
        'modelId' => $this->asset->id,
    ])
        ->set('file', $jpg)
        ->call('upload')
        ->assertHasNoErrors()
        ->assertSee('vario-front');

    /** @var Media $media */
    $media = $this->asset->fresh()->getFirstMedia('attachments');
    expect($media)->not->toBeNull()
        ->and($media->disk)->toBe('asset_media');

    // Same household can stream the private file
    $this->actingAs($this->ownerA)
        ->get(route('assets.media.show', $media->id))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Different household is strictly forbidden (403)
    $this->actingAs($this->ownerB)
        ->get(route('assets.media.show', $media->id))
        ->assertForbidden();

    $this->actingAs($this->ownerB)
        ->delete(route('assets.media.destroy', $media->id))
        ->assertForbidden();

    expect(Media::find($media->id))->not->toBeNull();

    // Same household can delete the media
    $this->actingAs($this->ownerA)
        ->delete(route('assets.media.destroy', $media->id))
        ->assertRedirect();

    expect(Media::find($media->id))->toBeNull();
});

it('accepts PDF scans on documents and rejects disallowed file types or oversized files', function (): void {
    $this->actingAs($this->ownerA);
    app(HouseholdContext::class)->use($this->householdA);

    $pdf = UploadedFile::fake()->createWithContent(
        'stnk-scan.pdf',
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"
    );

    Livewire::test(MediaAttachments::class, [
        'modelType' => 'document',
        'modelId' => $this->doc->id,
    ])
        ->set('file', $pdf)
        ->call('upload')
        ->assertHasNoErrors()
        ->assertSee('stnk-scan');

    expect($this->doc->fresh()->getMedia('attachments'))->toHaveCount(1);

    // Reject disallowed executable/script mime
    $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
    Livewire::test(MediaAttachments::class, [
        'modelType' => 'document',
        'modelId' => $this->doc->id,
    ])
        ->set('file', $badFile)
        ->call('upload')
        ->assertHasErrors(['file']);

    // Reject oversized file (>10MB)
    $hugeFile = UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf');
    Livewire::test(MediaAttachments::class, [
        'modelType' => 'document',
        'modelId' => $this->doc->id,
    ])
        ->set('file', $hugeFile)
        ->call('upload')
        ->assertHasErrors(['file']);
});
