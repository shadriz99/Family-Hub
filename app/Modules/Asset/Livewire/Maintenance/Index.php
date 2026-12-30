<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Maintenance;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\PlannedExpenseData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
final class Index extends Component
{
    #[Url]
    public string $statusFilter = 'active'; // active, paused

    // Snooze Modal
    public bool $showSnoozeModal = false;

    #[Locked]
    public ?string $snoozePlanId = null;

    public ?int $snoozeDays = 7;

    public function openSnooze(string $planId): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $plan = MaintenancePlan::where('household_id', $household?->id)->findOrFail($planId);

        $this->snoozePlanId = $plan->id;
        $this->snoozeDays = 7;
        $this->showSnoozeModal = true;
    }

    public function saveSnooze(): void
    {
        if (! $this->snoozePlanId) {
            return;
        }

        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $this->validate([
            'snoozeDays' => 'required|integer|min:1|max:365',
        ]);

        $plan = MaintenancePlan::where('household_id', $household->id)
            ->where('id', $this->snoozePlanId)
            ->first();
        if ($plan) {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $today = CarbonImmutable::parse(CarbonImmutable::now($tz)->toDateString())->startOfDay();
            $effectiveDue = $plan->effectiveDueDate();
            $base = ($effectiveDue !== null && $effectiveDue->toDateString() > $today->toDateString())
                ? CarbonImmutable::parse($effectiveDue->toDateString())->startOfDay()
                : $today;
            $plan->snoozed_until = $base->addDays((int) $this->snoozeDays);
            $plan->save();
        }

        $this->showSnoozeModal = false;
    }

    public function toggleActive(string $planId, FinanceGateway $financeGateway): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $plan = MaintenancePlan::with('asset')
            ->where('household_id', $household->id)
            ->where('id', $planId)
            ->first();

        if (! $plan) {
            return;
        }

        DB::transaction(function () use ($plan, $financeGateway): void {
            $plan->is_active = ! $plan->is_active;
            $plan->save();

            if (! $plan->is_active) {
                try {
                    $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                } catch (\Throwable) {
                }
            } elseif ($plan->add_to_finance_plan && $plan->estimated_cost && $plan->next_due_on) {
                $catId = $financeGateway->defaultCategoryId('asset_maintenance') ?? '';
                if ($catId !== '') {
                    $assetName = $plan->asset->name ?? 'Aset';
                    $financeGateway->upsertPlannedExpense(new PlannedExpenseData(
                        name: "Perawatan: {$plan->name} – {$assetName}",
                        categoryId: $catId,
                        accountId: null,
                        amount: $plan->estimated_cost,
                        dueDate: $plan->next_due_on,
                        sourceType: 'asset_maintenance',
                        sourceId: $plan->id,
                    ));
                }
            }
        });
    }

    public function deletePlan(string $planId, FinanceGateway $financeGateway): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $plan = MaintenancePlan::where('household_id', $household?->id)->where('id', $planId)->first();
        if ($plan) {
            try {
                $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
            } catch (\Throwable) {
            }
            $plan->delete();
        }
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $tz = $household?->timezone ?: 'Asia/Jakarta';
        $today = CarbonImmutable::parse(CarbonImmutable::now($tz)->toDateString())->startOfDay();

        $allPlans = MaintenancePlan::query()
            ->with(['asset.location', 'vendor'])
            ->where('household_id', $household?->id)
            ->get();

        $activePlans = $allPlans->where('is_active', true);
        $pausedPlans = $allPlans->where('is_active', false);

        $grouped = [
            'overdue' => [],
            'due' => [],
            'soon' => [],
            'ok' => [],
        ];

        foreach ($activePlans as $plan) {
            $status = $plan->computedStatus($today, $plan->asset?->current_meter, $tz);
            $grouped[$status->value][] = $plan;
        }

        return view('modules.asset.maintenance.index', [
            'grouped' => $grouped,
            'pausedPlans' => $pausedPlans,
            'totalCount' => $activePlans->count(),
            'pausedCount' => $pausedPlans->count(),
        ])->layout('layouts.app', ['title' => 'Jadwal Perawatan']);
    }
}
