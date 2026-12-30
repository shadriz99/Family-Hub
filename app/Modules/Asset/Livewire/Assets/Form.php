<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Assets;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Enums\DocumentType;
use App\Modules\Asset\Enums\IntervalUnit;
use App\Modules\Asset\Enums\MaintenanceTrigger;
use App\Modules\Asset\Enums\MeterUnit;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetCategory;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Models\Location;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Services\UpdateMeter;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Form extends Component
{
    #[Locked]
    public ?string $assetId = null;

    // Fields
    public string $name = '';
    public string $category_id = '';
    public ?string $location_id = null;
    public string $brand = '';
    public string $model = '';
    public string $serial_number = '';
    public string $plate_number = '';
    public ?string $purchase_date = null;
    public ?int $purchase_price = null;
    public string $purchased_from = '';
    public string $status = 'active';
    public ?string $meter_unit = null;
    public ?int $initial_meter = null;
    public bool $hasMeterReadings = false;
    public bool $is_favorite = false;
    public string $notes = '';

    // Quick warranty (AC3)
    public ?string $warranty_until_date = null;
    public ?int $warranty_months = null;

    // Finance integration (AC4)
    public bool $record_expense = false;
    public ?string $account_id = null;

    /**
     * @var array<int, bool>
     */
    public array $selected_templates = [];

    public function mount(?string $asset = null): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        if ($asset) {
            $existing = Asset::where('household_id', $household?->id)->where('id', $asset)->firstOrFail();
            $this->assetId = $existing->id;
            $this->name = $existing->name;
            $this->category_id = $existing->category_id;
            $this->location_id = $existing->location_id;
            $this->brand = $existing->brand ?? '';
            $this->model = $existing->model ?? '';
            $this->serial_number = $existing->serial_number ?? '';
            $this->plate_number = $existing->plate_number ?? '';
            $this->purchase_date = $existing->purchase_date?->toDateString();
            $this->purchase_price = $existing->purchase_price;
            $this->purchased_from = $existing->purchased_from ?? '';
            $this->status = $existing->status->value;
            $this->meter_unit = $existing->meter_unit?->value;
            $this->initial_meter = $existing->current_meter;
            $this->hasMeterReadings = $existing->meterReadings()->exists();
            $this->is_favorite = $existing->is_favorite;
            $this->notes = $existing->notes ?? '';
        } else {
            $firstCategory = AssetCategory::where('household_id', $household?->id)->first();
            if ($firstCategory) {
                $this->category_id = $firstCategory->id;
                $this->updatedCategoryId($firstCategory->id);
            }
        }
    }

    public function updatedCategoryId(string $categoryId): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $cat = AssetCategory::where('household_id', $household?->id)->find($categoryId);
        if (! $cat) {
            return;
        }

        if ($cat->meter_unit !== null || $cat->is_vehicle) {
            $this->meter_unit = $cat->meter_unit !== null ? $cat->meter_unit->value : MeterUnit::Km->value;
        } else {
            $this->meter_unit = null;
            if (! $this->hasMeterReadings) {
                $this->initial_meter = null;
            }
            if (! $this->assetId) {
                $this->plate_number = '';
            }
        }

        // Reset & reload templates from config when creating a new asset
        if (! $this->assetId) {
            $this->selected_templates = [];
            if ($cat->system_key) {
                $templates = config("asset_templates.{$cat->system_key}", []);
                foreach ($templates as $idx => $t) {
                    $this->selected_templates[$idx] = true;
                }
            }
        }
    }

    public function updatedMeterUnit(?string $unit): void
    {
        if ($unit === null || $unit === '') {
            $this->meter_unit = null;
            if (! $this->hasMeterReadings) {
                $this->initial_meter = null;
            }
        }
    }

    public function updatedWarrantyMonths(?int $months): void
    {
        if ($months && $months > 0) {
            $household = app(HouseholdContext::class)->currentOrNull();
            $today = CarbonImmutable::parse(
                CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString()
            )->startOfDay();
            $base = $this->purchase_date ? CarbonImmutable::parse($this->purchase_date) : $today;
            $this->warranty_until_date = $base->addMonthsNoOverflow($months)->toDateString();
        }
    }

    public function save(FinanceGateway $financeGateway, UpdateMeter $updateMeter): mixed
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return null;
        }

        $this->location_id = $this->location_id !== '' ? $this->location_id : null;
        $this->meter_unit = $this->meter_unit !== '' ? $this->meter_unit : null;
        $this->purchase_date = $this->purchase_date !== '' ? $this->purchase_date : null;
        $this->warranty_until_date = $this->warranty_until_date !== '' ? $this->warranty_until_date : null;
        $this->account_id = $this->account_id !== '' ? $this->account_id : null;

        $this->validate([
            'name' => 'required|string|max:100',
            'category_id' => ['required', Rule::exists('ast_categories', 'id')->where('household_id', $household->id)],
            'location_id' => ['nullable', Rule::exists('ast_locations', 'id')->where('household_id', $household->id)],
            'brand' => 'nullable|string|max:60',
            'model' => 'nullable|string|max:60',
            'serial_number' => 'nullable|string|max:80',
            'plate_number' => 'nullable|string|max:20',
            'purchase_date' => 'nullable|date',
            'purchase_price' => 'nullable|integer|min:0',
            'purchased_from' => 'nullable|string|max:100',
            'status' => ['required', Rule::enum(AssetStatus::class)],
            'meter_unit' => ['nullable', Rule::enum(MeterUnit::class)],
            'initial_meter' => 'nullable|integer|min:0',
            'warranty_until_date' => 'nullable|date',
            'account_id' => ['nullable', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'notes' => 'nullable|string',
        ]);

        $cat = AssetCategory::where('household_id', $household->id)->find($this->category_id);
        $plate = $this->plate_number !== '' ? strtoupper(trim(preg_replace('/\s+/', ' ', $this->plate_number) ?? '')) : null;

        $createdAsset = DB::transaction(function () use ($household, $cat, $plate, $financeGateway, $updateMeter) {
            $user = auth()->user();
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $today = CarbonImmutable::parse(CarbonImmutable::now($tz)->toDateString())->startOfDay();

            $pDate = $this->purchase_date ? CarbonImmutable::parse($this->purchase_date) : null;

            if ($this->assetId) {
                $asset = Asset::where('household_id', $household->id)->findOrFail($this->assetId);
                $hasExistingReadings = $asset->meterReadings()->exists();
                $meterUnitEnum = $this->meter_unit ? MeterUnit::from($this->meter_unit) : null;

                $updatePayload = [
                    'name' => $this->name,
                    'category_id' => $this->category_id,
                    'location_id' => $this->location_id ?: null,
                    'brand' => $this->brand ?: null,
                    'model' => $this->model ?: null,
                    'serial_number' => $this->serial_number ?: null,
                    'plate_number' => $plate,
                    'purchase_date' => $pDate,
                    'purchase_price' => $this->purchase_price,
                    'purchased_from' => $this->purchased_from ?: null,
                    'status' => AssetStatus::from($this->status),
                    'meter_unit' => $meterUnitEnum,
                    'is_favorite' => $this->is_favorite,
                    'notes' => $this->notes ?: null,
                ];

                // Only adjust baseline current_meter if no meter history readings exist yet
                if (! $hasExistingReadings) {
                    if ($meterUnitEnum === null) {
                        $updatePayload['current_meter'] = null;
                        $updatePayload['meter_updated_on'] = null;
                    } elseif ($this->initial_meter !== null && $this->initial_meter !== $asset->current_meter) {
                        $updatePayload['current_meter'] = $this->initial_meter;
                        $updatePayload['meter_updated_on'] = $pDate ?? $today;
                    }
                }

                $asset->update($updatePayload);

                if (! $hasExistingReadings && $meterUnitEnum !== null && $this->initial_meter !== null && $this->initial_meter > 0) {
                    $updateMeter->handle(
                        asset: $asset,
                        rawReading: $this->initial_meter,
                        readOn: $pDate ?? $today,
                        isReset: false,
                        source: 'manual',
                        actor: $user,
                    );
                }

                return $asset;
            }

            // Create new asset
            $meterUnitEnum = $this->meter_unit ? MeterUnit::from($this->meter_unit) : null;
            $initialMeterVal = $meterUnitEnum !== null ? $this->initial_meter : null;

            $asset = Asset::create([
                'household_id' => $household->id,
                'name' => $this->name,
                'category_id' => $this->category_id,
                'location_id' => $this->location_id ?: null,
                'brand' => $this->brand ?: null,
                'model' => $this->model ?: null,
                'serial_number' => $this->serial_number ?: null,
                'plate_number' => $plate,
                'purchase_date' => $pDate,
                'purchase_price' => $this->purchase_price,
                'purchased_from' => $this->purchased_from ?: null,
                'status' => AssetStatus::from($this->status),
                'meter_unit' => $meterUnitEnum,
                'current_meter' => $initialMeterVal,
                'meter_updated_on' => $initialMeterVal !== null ? ($pDate ?? $today) : null,
                'is_favorite' => $this->is_favorite,
                'notes' => $this->notes ?: null,
                'created_by' => $user?->id,
            ]);

            // If initial meter is set, write to meter readings
            if ($initialMeterVal !== null && $initialMeterVal > 0) {
                $updateMeter->handle(
                    asset: $asset,
                    rawReading: $initialMeterVal,
                    readOn: $pDate ?? $today,
                    isReset: false,
                    source: 'manual',
                    actor: $user,
                );
            }

            // Quick warranty (AC3)
            if (! empty($this->warranty_until_date)) {
                AssetDocument::create([
                    'household_id' => $household->id,
                    'asset_id' => $asset->id,
                    'type' => DocumentType::Warranty,
                    'title' => 'Garansi ' . $asset->name,
                    'issued_on' => $pDate,
                    'expires_on' => CarbonImmutable::parse($this->warranty_until_date),
                    'remind_days' => [30, 7, 0],
                    'status' => DocumentStatus::Active,
                    'created_by' => $user?->id,
                ]);
            }

            // Finance recording (AC4)
            if ($this->record_expense && $this->purchase_price && $this->purchase_price > 0 && ! empty($this->account_id)) {
                $catId = $financeGateway->defaultCategoryId('asset_purchase')
                    ?? $financeGateway->defaultCategoryId('asset_maintenance')
                    ?? '';

                if ($catId !== '') {
                    $txId = $financeGateway->recordExpense(new ExpenseData(
                        accountId: $this->account_id,
                        categoryId: $catId,
                        amount: $this->purchase_price,
                        occurredOn: $pDate ?? $today,
                        note: 'Pembelian aset: ' . $asset->name,
                        sourceType: 'ast_asset',
                        sourceId: $asset->id,
                    ));

                    if ($txId) {
                        $asset->update(['purchase_transaction_id' => $txId]);
                    }
                }
            }

            // Create selected template maintenance plans (AC5)
            if ($cat?->system_key) {
                $templates = config("asset_templates.{$cat->system_key}", []);
                foreach ($templates as $idx => $tmpl) {
                    if (! empty($this->selected_templates[$idx])) {
                        $trigger = MaintenanceTrigger::from($tmpl['trigger']);
                        $plan = new MaintenancePlan([
                            'household_id' => $household->id,
                            'asset_id' => $asset->id,
                            'name' => $tmpl['name'],
                            'trigger' => $trigger,
                            'interval_value' => $tmpl['interval_value'] ?? null,
                            'interval_unit' => isset($tmpl['interval_unit']) ? IntervalUnit::from($tmpl['interval_unit']) : null,
                            'meter_interval' => $tmpl['meter_interval'] ?? null,
                            'instructions' => $tmpl['instructions'] ?? null,
                            'is_active' => true,
                            'created_by' => $user?->id,
                        ]);

                        $plan->next_due_on = $plan->calculateNextDueDate($pDate ?? $today, $tz);
                        $plan->next_due_meter = $plan->calculateNextDueMeter($asset->current_meter ?? 0);
                        $plan->save();
                    }
                }
            }

            return $asset;
        });

        return redirect()->route('assets.show', $createdAsset->id);
    }

    public function render(FinanceGateway $financeGateway): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        $categories = AssetCategory::query()
            ->where('household_id', $household?->id)
            ->orderBy('name')
            ->get();

        $locations = Location::query()
            ->where('household_id', $household?->id)
            ->orderBy('sort_order')
            ->get();

        $selectedCategory = $categories->firstWhere('id', $this->category_id);
        $templates = $selectedCategory?->system_key
            ? config("asset_templates.{$selectedCategory->system_key}", [])
            : [];

        $accountOptions = $financeGateway->accountOptions();

        return view('modules.asset.assets.form', [
            'categories' => $categories,
            'locations' => $locations,
            'selectedCategory' => $selectedCategory,
            'templates' => $templates,
            'accountOptions' => $accountOptions,
        ])->layout('layouts.app', ['title' => $this->assetId ? 'Edit Aset' : 'Tambah Aset']);
    }
}
