<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Services\UpdateMeter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

final class QuickMeterLog extends Component
{
    public bool $showModal = false;

    public ?string $selectedAssetId = null;

    public ?int $meterInput = null;

    public string $meterDate = '';

    public bool $meterIsReset = false;

    public ?string $successMessage = null;

    public function mount(?string $defaultAssetId = null): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $this->meterDate = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();

        if ($defaultAssetId !== null && $defaultAssetId !== '') {
            $this->selectedAssetId = $defaultAssetId;
        }
    }

    public function openModal(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;
        $this->meterDate = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->meterIsReset = false;

        $assets = Asset::query()
            ->where('household_id', $household->id)
            ->where('status', AssetStatus::Active)
            ->whereNotNull('meter_unit')
            ->orderByDesc('is_favorite')
            ->orderBy('name')
            ->get();

        if ($assets->isEmpty()) {
            return;
        }

        $target = ($this->selectedAssetId !== null)
            ? $assets->firstWhere('id', $this->selectedAssetId)
            : null;
        $target ??= $assets->first();

        $this->selectedAssetId = $target->id;
        $this->meterInput = $target->current_meter;
        $this->showModal = true;
    }

    public function updatedSelectedAssetId(?string $assetId): void
    {
        if ($assetId === null || $assetId === '') {
            return;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        $asset = Asset::query()
            ->where('household_id', $household?->id)
            ->where('status', AssetStatus::Active)
            ->whereNotNull('meter_unit')
            ->find($assetId);

        if ($asset !== null) {
            $this->meterInput = $asset->current_meter;
            $this->resetErrorBag('meterInput');
        }
    }

    public function saveMeter(UpdateMeter $updateMeter): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $this->validate([
            'selectedAssetId' => [
                'required',
                Rule::exists('ast_assets', 'id')->where('household_id', $household->id),
            ],
            'meterInput' => 'required|integer|min:0',
            'meterDate' => 'required|date',
        ], [
            'selectedAssetId.required' => 'Pilih aset bermeter terlebih dahulu.',
            'meterInput.required' => 'Angka meter wajib diisi.',
        ]);

        $asset = Asset::query()
            ->where('household_id', $household->id)
            ->where('status', AssetStatus::Active)
            ->whereNotNull('meter_unit')
            ->findOrFail($this->selectedAssetId);

        try {
            $updateMeter->handle(
                asset: $asset,
                rawReading: (int) $this->meterInput,
                readOn: CarbonImmutable::parse($this->meterDate),
                isReset: $this->meterIsReset,
                source: 'manual',
                actor: auth()->user(),
            );

            $unitLabel = $asset->meter_unit?->label() ?? 'km';
            $this->successMessage = "Meter {$asset->name} diperbarui ke " . number_format((int) $asset->fresh()?->current_meter, 0, ',', '.') . " {$unitLabel}.";
            $this->showModal = false;
            $this->dispatch('asset-meter-updated');
        } catch (\Throwable $e) {
            $this->addError('meterInput', $e->getMessage());
        }
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        $meteredAssets = $household
            ? Asset::query()
                ->where('household_id', $household->id)
                ->where('status', AssetStatus::Active)
                ->whereNotNull('meter_unit')
                ->orderByDesc('is_favorite')
                ->orderBy('name')
                ->get()
            : collect();

        $selectedAsset = $this->selectedAssetId
            ? $meteredAssets->firstWhere('id', $this->selectedAssetId)
            : $meteredAssets->first();

        return view('modules.asset.quick-meter-log', [
            'meteredAssets' => $meteredAssets,
            'selectedAsset' => $selectedAsset,
        ]);
    }
}
