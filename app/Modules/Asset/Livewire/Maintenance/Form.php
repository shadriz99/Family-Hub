<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Maintenance;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\IntervalUnit;
use App\Modules\Asset\Enums\MaintenanceTrigger;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Models\Vendor;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\PlannedExpenseData;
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
    public ?string $planId = null;

    #[Locked]
    public string $assetId = '';

    public string $name = '';
    public string $trigger = 'time';
    public ?int $interval_value = 3;
    public string $interval_unit = 'month';
    public ?int $meter_interval = null;
    public ?string $last_done_on = null;
    public ?int $last_done_meter = null;
    public ?int $estimated_cost = null;
    public ?string $vendor_id = null;
    public int $remind_days_before = 7;
    public bool $add_to_finance_plan = false;
    public string $instructions = '';

    public function mount(?string $asset = null, ?string $plan = null): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        if ($plan) {
            $existing = MaintenancePlan::where('household_id', $household?->id)->where('id', $plan)->firstOrFail();
            $this->planId = $existing->id;
            $this->assetId = $existing->asset_id;
            $this->name = $existing->name;
            $this->trigger = $existing->trigger->value;
            $this->interval_value = $existing->interval_value;
            $this->interval_unit = $existing->interval_unit->value ?? 'month';
            $this->meter_interval = $existing->meter_interval;
            $this->last_done_on = $existing->last_done_on?->toDateString();
            $this->last_done_meter = $existing->last_done_meter;
            $this->estimated_cost = $existing->estimated_cost;
            $this->vendor_id = $existing->vendor_id;
            $this->remind_days_before = $existing->remind_days_before;
            $this->add_to_finance_plan = $existing->add_to_finance_plan;
            $this->instructions = $existing->instructions ?? '';
        } elseif ($asset) {
            $assetRecord = Asset::where('household_id', $household?->id)->findOrFail($asset);
            $this->assetId = $assetRecord->id;
        }
    }

    public function save(FinanceGateway $financeGateway): mixed
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return null;
        }

        $this->vendor_id = $this->vendor_id !== '' ? $this->vendor_id : null;
        $this->last_done_on = $this->last_done_on !== '' ? $this->last_done_on : null;

        $this->validate([
            'assetId' => ['required', Rule::exists('ast_assets', 'id')->where('household_id', $household->id)],
            'name' => 'required|string|max:100',
            'trigger' => ['required', Rule::enum(MaintenanceTrigger::class)],
            'interval_value' => 'nullable|integer|min:1',
            'interval_unit' => ['nullable', Rule::enum(IntervalUnit::class)],
            'meter_interval' => 'nullable|integer|min:10',
            'last_done_on' => 'nullable|date',
            'last_done_meter' => 'nullable|integer|min:0',
            'estimated_cost' => 'nullable|integer|min:0',
            'vendor_id' => ['nullable', Rule::exists('ast_vendors', 'id')->where('household_id', $household->id)],
            'remind_days_before' => 'integer|min:0|max:90',
            'instructions' => 'nullable|string',
        ]);

        $asset = Asset::where('household_id', $household->id)->findOrFail($this->assetId);
        $user = auth()->user();

        $trigger = MaintenanceTrigger::from($this->trigger);
        $intUnit = $this->interval_unit ? IntervalUnit::from($this->interval_unit) : null;
        $lastDoneDate = $this->last_done_on ? CarbonImmutable::parse($this->last_done_on) : null;
        $tz = $household->timezone ?: 'Asia/Jakarta';

        DB::transaction(function () use ($household, $asset, $user, $trigger, $intUnit, $lastDoneDate, $tz, $financeGateway): void {
            $oldNextDueOn = null;

            if ($this->planId) {
                $plan = MaintenancePlan::where('household_id', $household->id)
                    ->where('asset_id', $asset->id)
                    ->findOrFail($this->planId);
                $oldNextDueOn = $plan->next_due_on?->toDateString();
                $plan->update([
                    'name' => $this->name,
                    'trigger' => $trigger,
                    'interval_value' => $this->interval_value,
                    'interval_unit' => $intUnit,
                    'meter_interval' => $this->meter_interval,
                    'last_done_on' => $lastDoneDate,
                    'last_done_meter' => $this->last_done_meter,
                    'estimated_cost' => $this->estimated_cost,
                    'vendor_id' => $this->vendor_id ?: null,
                    'remind_days_before' => $this->remind_days_before,
                    'add_to_finance_plan' => $this->add_to_finance_plan,
                    'instructions' => $this->instructions ?: null,
                ]);
            } else {
                $plan = new MaintenancePlan([
                    'household_id' => $household->id,
                    'asset_id' => $asset->id,
                    'name' => $this->name,
                    'trigger' => $trigger,
                    'interval_value' => $this->interval_value,
                    'interval_unit' => $intUnit,
                    'meter_interval' => $this->meter_interval,
                    'last_done_on' => $lastDoneDate,
                    'last_done_meter' => $this->last_done_meter,
                    'estimated_cost' => $this->estimated_cost,
                    'vendor_id' => $this->vendor_id ?: null,
                    'remind_days_before' => $this->remind_days_before,
                    'add_to_finance_plan' => $this->add_to_finance_plan,
                    'instructions' => $this->instructions ?: null,
                    'is_active' => true,
                    'created_by' => $user?->id,
                ]);
            }

            // Calculate next due on & meter
            $plan->next_due_on = $plan->calculateNextDueDate($lastDoneDate, $tz);
            $plan->next_due_meter = $plan->calculateNextDueMeter($this->last_done_meter ?? $asset->current_meter ?? 0);
            $plan->save();

            // BR-AST-030: Upsert or clean up PlannedItem in Finance
            if ($plan->is_active && $this->add_to_finance_plan && $plan->estimated_cost && $plan->next_due_on) {
                if ($this->planId !== null && $oldNextDueOn !== null && $oldNextDueOn !== $plan->next_due_on->toDateString()) {
                    try {
                        $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                    } catch (\Throwable) {
                    }
                }

                $catId = $financeGateway->defaultCategoryId('asset_maintenance') ?? '';
                if ($catId !== '') {
                    $financeGateway->upsertPlannedExpense(new PlannedExpenseData(
                        name: "Perawatan: {$plan->name} – {$asset->name}",
                        categoryId: $catId,
                        accountId: null,
                        amount: $plan->estimated_cost,
                        dueDate: $plan->next_due_on,
                        sourceType: 'asset_maintenance',
                        sourceId: $plan->id,
                    ));
                }
            } elseif ($this->planId !== null) {
                try {
                    $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                } catch (\Throwable) {
                }
            }
        });

        return redirect()->route('assets.show', ['asset' => $asset->id, 'tab' => 'maintenance']);
    }

    public function delete(FinanceGateway $financeGateway): mixed
    {
        if (! $this->planId) {
            return null;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        $plan = MaintenancePlan::where('household_id', $household?->id)->findOrFail($this->planId);
        $assetId = $plan->asset_id;

        DB::transaction(function () use ($plan, $financeGateway): void {
            try {
                $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
            } catch (\Throwable) {
            }

            $plan->delete();
        });

        return redirect()->route('assets.show', ['asset' => $assetId, 'tab' => 'maintenance']);
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        $asset = Asset::where('household_id', $household?->id)->findOrFail($this->assetId);
        $vendors = Vendor::where('household_id', $household?->id)->orderBy('name')->get();

        return view('modules.asset.maintenance.form', [
            'asset' => $asset,
            'vendors' => $vendors,
        ])->layout('layouts.app', ['title' => $this->planId ? 'Edit Jadwal Perawatan' : 'Tambah Jadwal Perawatan']);
    }
}
