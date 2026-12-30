<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Locations;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Index extends Component
{
    public string $newName = '';
    public string $newIcon = 'home';

    #[Locked]
    public ?string $editingId = null;

    public string $editName = '';
    public string $editIcon = 'home';
    public int $editSortOrder = 0;

    /**
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            'home' => 'Rumah / Umum',
            'sofa' => 'Ruang Tamu',
            'tv' => 'Ruang Keluarga',
            'utensils' => 'Dapur',
            'bed' => 'Kamar Tidur',
            'baby' => 'Kamar Anak',
            'bath' => 'Kamar Mandi',
            'warehouse' => 'Garasi / Carport',
            'trees' => 'Halaman / Taman',
            'archive' => 'Gudang / Penyimpanan',
            'box' => 'Lainnya',
        ];
    }

    public function createLocation(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $this->validate([
            'newName' => 'required|string|max:60',
            'newIcon' => 'nullable|string|max:40',
        ]);

        $maxSort = (int) (Location::where('household_id', $household->id)->max('sort_order') ?? 0);

        Location::create([
            'household_id' => $household->id,
            'name' => trim($this->newName),
            'icon' => $this->newIcon !== '' ? $this->newIcon : 'home',
            'sort_order' => $maxSort + 1,
            'created_by' => auth()->id(),
        ]);

        $this->newName = '';
        $this->newIcon = 'home';
    }

    public function edit(string $id): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $loc = Location::where('household_id', $household?->id)->findOrFail($id);
        $this->editingId = $loc->id;
        $this->editName = $loc->name;
        $this->editIcon = $loc->icon ?? 'home';
        $this->editSortOrder = $loc->sort_order;
    }

    public function updateLocation(): void
    {
        if (! $this->editingId) {
            return;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        $loc = Location::where('household_id', $household?->id)->findOrFail($this->editingId);

        $this->validate([
            'editName' => 'required|string|max:60',
            'editIcon' => 'nullable|string|max:40',
            'editSortOrder' => 'integer|min:0|max:9999',
        ]);

        $loc->update([
            'name' => trim($this->editName),
            'icon' => $this->editIcon !== '' ? $this->editIcon : 'home',
            'sort_order' => $this->editSortOrder,
        ]);
        $this->editingId = null;
    }

    public function moveUp(string $id): void
    {
        $this->reorderLocation($id, -1);
    }

    public function moveDown(string $id): void
    {
        $this->reorderLocation($id, 1);
    }

    private function reorderLocation(string $id, int $direction): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $locations = Location::where('household_id', $household->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->values();

        $index = $locations->search(fn (Location $loc): bool => $loc->id === $id);
        if (! is_int($index)) {
            return;
        }

        $swapIndex = $index + $direction;
        if ($swapIndex < 0 || $swapIndex >= $locations->count()) {
            return;
        }

        DB::transaction(function () use ($locations, $index, $swapIndex): void {
            $items = $locations->all();
            $temp = $items[$index];
            $items[$index] = $items[$swapIndex];
            $items[$swapIndex] = $temp;

            foreach ($items as $pos => $item) {
                $newOrder = $pos + 1;
                if ($item->sort_order !== $newOrder) {
                    $item->update(['sort_order' => $newOrder]);
                }
            }
        });
    }

    public function deleteLocation(string $id): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $loc = Location::withCount('assets')->where('household_id', $household?->id)->findOrFail($id);

        if ($loc->assets_count > 0) {
            $this->addError('delete', 'Lokasi masih digunakan oleh ' . $loc->assets_count . ' aset.');

            return;
        }

        $loc->delete();
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $locations = Location::withCount(['assets', 'issues'])
            ->where('household_id', $household?->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('modules.asset.locations.index', [
            'locations' => $locations,
            'iconOptions' => self::iconOptions(),
        ])->layout('layouts.app', ['title' => 'Kelola Lokasi & Ruangan']);
    }
}
