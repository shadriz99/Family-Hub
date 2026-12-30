<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Assets;

use App\Core\Enums\ReminderStatus;
use App\Core\Models\Reminder;
use App\Core\Services\ReminderService;
use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Actions\DeleteServiceRecord;
use App\Modules\Asset\Actions\DisposeAsset;
use App\Modules\Asset\Enums\AssetStatus;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Models\MeterReading;
use App\Modules\Asset\Models\ServiceRecord;
use App\Modules\Asset\Services\DocumentReminderSync;
use App\Modules\Asset\Services\UpdateMeter;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\PlannedExpenseData;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
final class Show extends Component
{
    #[Locked]
    public string $assetId;

    #[Url]
    public string $tab = 'summary'; // summary, maintenance, history, documents, issues

    // Modal Update Meter
    public bool $showMeterModal = false;
    public ?int $meterInput = null;
    public string $meterDate = '';
    public bool $meterIsReset = false;

    // Modal Snooze Maintenance
    public bool $showSnoozeModal = false;

    #[Locked]
    public ?string $snoozePlanId = null;

    public ?int $snoozeDays = 7;
    public string $snoozeReason = '';

    // Modal Dispose Asset
    public bool $showDisposeModal = false;
    public string $disposeStatus = 'sold';
    public string $disposeDate = '';

    public function mount(string $asset): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $record = Asset::where('household_id', $household?->id)->where('id', $asset)->firstOrFail();
        $this->assetId = $record->id;
        $todayStr = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->meterDate = $todayStr;
        $this->disposeDate = $todayStr;
    }

    public function openMeterModal(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $asset = $this->getAsset();
        $this->meterInput = $asset->current_meter;
        $this->meterDate = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->meterIsReset = false;
        $this->showMeterModal = true;
    }

    public function saveMeter(UpdateMeter $updateMeter): void
    {
        $asset = $this->getAsset();

        $this->validate([
            'meterInput' => 'required|integer|min:0',
            'meterDate' => 'required|date',
        ], [
            'meterInput.required' => 'Angka meter wajib diisi.',
        ]);

        try {
            $updateMeter->handle(
                asset: $asset,
                rawReading: (int) $this->meterInput,
                readOn: CarbonImmutable::parse($this->meterDate),
                isReset: $this->meterIsReset,
                source: 'manual',
                actor: auth()->user(),
            );

            $this->showMeterModal = false;
        } catch (\Throwable $e) {
            $this->addError('meterInput', $e->getMessage());
        }
    }

    public function openSnoozeModal(string $planId): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $plan = MaintenancePlan::where('household_id', $household?->id)
            ->where('asset_id', $this->assetId)
            ->findOrFail($planId);

        $this->snoozePlanId = $plan->id;
        $this->snoozeDays = 7;
        $this->snoozeReason = '';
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
            ->where('asset_id', $this->assetId)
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
            ->where('asset_id', $this->assetId)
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
        $plan = MaintenancePlan::where('household_id', $household?->id)
            ->where('asset_id', $this->assetId)
            ->where('id', $planId)
            ->first();
        if ($plan) {
            try {
                $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
            } catch (\Throwable) {
            }
            $plan->delete();
        }
    }

    public function openDisposeModal(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $this->disposeStatus = 'sold';
        $this->disposeDate = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->showDisposeModal = true;
    }

    public function saveDispose(DisposeAsset $disposeAsset): void
    {
        $asset = $this->getAsset();

        $this->validate([
            'disposeStatus' => ['required', Rule::in([AssetStatus::Sold->value, AssetStatus::Disposed->value, AssetStatus::Lost->value])],
            'disposeDate' => 'required|date',
        ]);

        $disposeAsset->handle(
            asset: $asset,
            status: AssetStatus::from($this->disposeStatus),
            disposedOn: CarbonImmutable::parse($this->disposeDate),
        );

        $this->showDisposeModal = false;
    }

    public function reactivateAsset(): void
    {
        $asset = $this->getAsset();

        if ($asset->status === AssetStatus::Active) {
            return;
        }

        $asset->update([
            'status' => AssetStatus::Active,
            'disposed_on' => null,
        ]);
    }

    public function deleteAsset(
        FinanceGateway $financeGateway,
        ReminderService $reminderService,
        DocumentReminderSync $documentReminderSync,
    ): mixed {
        $asset = $this->getAsset();

        DB::transaction(function () use ($asset, $financeGateway, $reminderService, $documentReminderSync): void {
            // Cancel linked maintenance planned items
            foreach ($asset->maintenancePlans as $plan) {
                try {
                    $financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                } catch (\Throwable) {
                }
            }

            // Cancel linked document planned items and expiry reminders
            foreach ($asset->documents as $doc) {
                if ($doc->add_to_finance_plan) {
                    try {
                        $financeGateway->cancelPlannedExpenses('asset_document', $doc->id);
                    } catch (\Throwable) {
                    }
                }
                $documentReminderSync->cancel($doc);
            }

            // Cancel any scheduled reminders directly tied to this asset (e.g. odometer reminders)
            $assetReminders = Reminder::query()
                ->where('household_id', $asset->household_id)
                ->where('remindable_type', $asset->getMorphClass())
                ->where('remindable_id', (string) $asset->getKey())
                ->where('status', ReminderStatus::Scheduled)
                ->get();

            foreach ($assetReminders as $reminder) {
                $reminderService->cancel($reminder);
            }

            $asset->delete();
        });

        return redirect()->route('assets.index');
    }

    public function deleteService(string $serviceRecordId, DeleteServiceRecord $deleteServiceRecord): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $service = ServiceRecord::where('household_id', $household?->id)
            ->where('asset_id', $this->assetId)
            ->where('id', $serviceRecordId)
            ->first();
        if ($service) {
            $deleteServiceRecord->handle($service, deleteExpenseTransaction: true);
        }
    }

    private function getAsset(): Asset
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        return Asset::query()
            ->with(['category', 'location', 'maintenancePlans.vendor', 'documents', 'serviceRecords.vendor', 'issues.reporter'])
            ->where('household_id', $household?->id)
            ->findOrFail($this->assetId);
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $asset = $this->getAsset();

        // Calculate total service costs
        $tz = $household?->timezone ?: 'Asia/Jakarta';
        $oneYearAgo = CarbonImmutable::parse(CarbonImmutable::now($tz)->toDateString())->startOfDay()->subYear();

        $allServiceRecords = $asset->serviceRecords;
        $totalCostAllTime = (int) $allServiceRecords->sum('cost');
        $totalCostPastYear = (int) $allServiceRecords
            ->filter(fn (ServiceRecord $r) => $r->performed_on->gte($oneYearAgo))
            ->sum('cost');

        // Finance deep-links & document renewal costs for TCO
        $financeEnabled = (bool) config('modules.finance', false) && Route::has('finance.transactions.show');
        $totalDocumentCost = 0;
        /** @var array<string, string> $documentTransactions */
        $documentTransactions = [];

        if ($financeEnabled && $household !== null && $asset->documents->isNotEmpty() && class_exists(Transaction::class)) {
            $docIds = $asset->documents->pluck('id')->all();
            $docTxs = Transaction::query()
                ->where('household_id', $household->id)
                ->where('source_type', 'ast_document')
                ->whereIn('source_id', $docIds)
                ->orderByDesc('occurred_on')
                ->get(['id', 'source_id', 'amount']);

            $totalDocumentCost = (int) $docTxs->sum('amount');
            foreach ($docTxs as $tx) {
                if ($tx->source_id !== null && ! isset($documentTransactions[$tx->source_id])) {
                    $documentTransactions[$tx->source_id] = $tx->id;
                }
            }
        }

        $purchasePrice = (int) ($asset->purchase_price ?? 0);
        $totalTco = $purchasePrice + $totalCostAllTime + $totalDocumentCost;

        // Meter History & Average Monthly Usage Rate
        $meterReadings = collect();
        $avgMonthlyUsage = null;
        $costPerMeterUnit = null;

        if ($asset->meter_unit !== null && $household !== null) {
            $meterReadings = MeterReading::query()
                ->where('household_id', $household->id)
                ->where('asset_id', $asset->id)
                ->orderByDesc('read_on')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            $earliest = MeterReading::query()
                ->where('household_id', $household->id)
                ->where('asset_id', $asset->id)
                ->orderBy('read_on')
                ->orderBy('created_at')
                ->first();

            $latest = $meterReadings->first();

            if ($earliest !== null && $latest !== null && $earliest->id !== $latest->id) {
                $daysSpan = $earliest->read_on->diffInDays($latest->read_on, false);
                $delta = $latest->reading - $earliest->reading;
                if ($daysSpan > 0 && $delta >= 0) {
                    $months = $daysSpan / 30.4375;
                    $avgMonthlyUsage = (int) round($delta / $months);
                }
            }

            if ($asset->current_meter !== null && $asset->current_meter > 0 && ($totalCostAllTime + $totalDocumentCost) > 0) {
                $costPerMeterUnit = (int) round(($totalCostAllTime + $totalDocumentCost) / $asset->current_meter);
            }
        }

        return view('modules.asset.assets.show', [
            'asset' => $asset,
            'totalCostAllTime' => $totalCostAllTime,
            'totalCostPastYear' => $totalCostPastYear,
            'purchasePrice' => $purchasePrice,
            'totalDocumentCost' => $totalDocumentCost,
            'totalTco' => $totalTco,
            'costPerMeterUnit' => $costPerMeterUnit,
            'financeEnabled' => $financeEnabled,
            'documentTransactions' => $documentTransactions,
            'meterReadings' => $meterReadings,
            'avgMonthlyUsage' => $avgMonthlyUsage,
        ])->layout('layouts.app', ['title' => $asset->name]);
    }
}
