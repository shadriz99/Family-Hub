<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Categories;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\MeterUnit;
use App\Modules\Asset\Models\AssetCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Index extends Component
{
    public string $newName = '';
    public string $newIcon = 'boxes';
    public bool $newTracksMeter = false;
    public string $newMeterUnit = 'km';
    public bool $newIsVehicle = false;

    #[Locked]
    public ?string $editingId = null;

    public string $editName = '';
    public string $editIcon = 'boxes';
    public bool $editTracksMeter = false;
    public string $editMeterUnit = 'km';
    public bool $editIsVehicle = false;

    /**
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            'tv' => 'Elektronik / TV',
            'wind' => 'AC / Pendingin',
            'refrigerator' => 'Peralatan Dapur',
            'shirt' => 'Laundry / Mesin Cuci',
            'bike' => 'Motor / Sepeda',
            'car' => 'Mobil / Kendaraan',
            'laptop' => 'Gadget & Komputer',
            'armchair' => 'Furnitur',
            'droplet' => 'Air & Pompa',
            'zap' => 'Listrik & Genset',
            'building' => 'Bangunan',
            'flower' => 'Taman',
            'wrench' => 'Perkakas',
            'boxes' => 'Lainnya',
        ];
    }

    public function updatedNewIsVehicle(bool $val): void
    {
        if ($val && ! $this->newTracksMeter) {
            $this->newTracksMeter = true;
            $this->newMeterUnit = MeterUnit::Km->value;
        }
    }

    public function updatedEditIsVehicle(bool $val): void
    {
        if ($val && ! $this->editTracksMeter) {
            $this->editTracksMeter = true;
            $this->editMeterUnit = MeterUnit::Km->value;
        }
    }

    public function createCategory(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $this->validate([
            'newName' => 'required|string|max:60',
            'newIcon' => 'nullable|string|max:50',
            'newMeterUnit' => ['nullable', Rule::enum(MeterUnit::class)],
        ], [
            'newName.required' => 'Nama kategori wajib diisi.',
        ]);

        $meterUnit = $this->newTracksMeter
            ? MeterUnit::from($this->newMeterUnit ?: MeterUnit::Km->value)
            : null;

        AssetCategory::create([
            'household_id' => $household->id,
            'name' => trim($this->newName),
            'icon' => $this->newIcon !== '' ? $this->newIcon : 'boxes',
            'meter_unit' => $meterUnit,
            'is_vehicle' => $this->newIsVehicle,
            'created_by' => auth()->id(),
        ]);

        $this->newName = '';
        $this->newIcon = 'boxes';
        $this->newTracksMeter = false;
        $this->newMeterUnit = MeterUnit::Km->value;
        $this->newIsVehicle = false;
    }

    public function edit(string $id): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $cat = AssetCategory::where('household_id', $household?->id)->findOrFail($id);

        $this->editingId = $cat->id;
        $this->editName = $cat->name;
        $this->editIcon = $cat->icon ?? 'boxes';
        $this->editTracksMeter = $cat->meter_unit !== null;
        $this->editMeterUnit = $cat->meter_unit !== null ? $cat->meter_unit->value : MeterUnit::Km->value;
        $this->editIsVehicle = $cat->is_vehicle;
    }

    public function updateCategory(): void
    {
        if (! $this->editingId) {
            return;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        $cat = AssetCategory::where('household_id', $household?->id)->findOrFail($this->editingId);

        $this->validate([
            'editName' => 'required|string|max:60',
            'editIcon' => 'nullable|string|max:50',
            'editMeterUnit' => ['nullable', Rule::enum(MeterUnit::class)],
        ], [
            'editName.required' => 'Nama kategori wajib diisi.',
        ]);

        $meterUnit = $this->editTracksMeter
            ? MeterUnit::from($this->editMeterUnit ?: MeterUnit::Km->value)
            : null;

        $cat->update([
            'name' => trim($this->editName),
            'icon' => $this->editIcon !== '' ? $this->editIcon : 'boxes',
            'meter_unit' => $meterUnit,
            'is_vehicle' => $this->editIsVehicle,
        ]);

        $this->editingId = null;
    }

    public function deleteCategory(string $id): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $cat = AssetCategory::withCount('assets')
            ->where('household_id', $household?->id)
            ->findOrFail($id);

        if ($cat->assets_count > 0) {
            $this->addError('delete', 'Kategori masih digunakan oleh ' . $cat->assets_count . ' aset.');

            return;
        }

        $cat->delete();
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $categories = AssetCategory::withCount('assets')
            ->where('household_id', $household?->id)
            ->orderBy('name')
            ->get();

        return view('modules.asset.categories.index', [
            'categories' => $categories,
            'iconOptions' => self::iconOptions(),
        ])->layout('layouts.app', ['title' => 'Kelola Kategori Aset']);
    }
}
