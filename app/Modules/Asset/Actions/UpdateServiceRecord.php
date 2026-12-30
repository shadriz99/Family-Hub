<?php

declare(strict_types=1);

namespace App\Modules\Asset\Actions;

use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Asset\Enums\ServiceType;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Models\ServiceRecord;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use App\Modules\Finance\DTO\PlannedExpenseData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class UpdateServiceRecord
{
    public function __construct(
        private readonly FinanceGateway $financeGateway,
    ) {
    }

    /**
     * @param array{
     *     type?: ServiceType|string,
     *     performed_on: CarbonImmutable|string,
     *     meter_reading?: int|string|null,
     *     vendor_id?: string|null,
     *     cost?: int,
     *     description?: string|null,
     *     parts?: string|null,
     *     record_expense?: bool,
     *     account_id?: string|null,
     *     category_id?: string|null,
     *     planned_item_id?: string|null,
     * } $data
     */
    public function handle(ServiceRecord $record, array $data, ?User $actor = null): ServiceRecord
    {
        return DB::transaction(function () use ($record, $data): ServiceRecord {
            $performedOn = is_string($data['performed_on'])
                ? CarbonImmutable::parse($data['performed_on'])
                : $data['performed_on'];

            $cost = (int) ($data['cost'] ?? 0);
            $type = isset($data['type']) && is_string($data['type'])
                ? ServiceType::from($data['type'])
                : ($data['type'] ?? $record->type);

            $meterReading = isset($data['meter_reading']) && $data['meter_reading'] !== ''
                ? (int) $data['meter_reading']
                : null;

            $record->update([
                'type' => $type,
                'performed_on' => $performedOn,
                'meter_reading' => $meterReading,
                'vendor_id' => $data['vendor_id'] ?? null,
                'cost' => $cost,
                'description' => $data['description'] ?? null,
                'parts' => $data['parts'] ?? null,
            ]);

            $asset = $record->asset;
            $assetName = $asset->name ?? 'Aset';

            // Synchronize linked Finance transaction
            $recordExpense = $data['record_expense'] ?? ($record->transaction_id !== null);
            $accountId = $data['account_id'] ?? null;

            if ($recordExpense && $cost > 0 && ! empty($accountId)) {
                $categoryId = $data['category_id']
                    ?? $this->financeGateway->defaultCategoryId('asset_maintenance')
                    ?? '';

                if ($categoryId !== '') {
                    $expenseData = new ExpenseData(
                        accountId: $accountId,
                        categoryId: $categoryId,
                        amount: $cost,
                        occurredOn: $performedOn,
                        note: 'Servis aset ' . $assetName . ($record->description ? ': ' . $record->description : ''),
                        sourceType: 'ast_service_record',
                        sourceId: $record->id,
                        plannedItemId: $data['planned_item_id'] ?? null,
                    );

                    if ($record->transaction_id !== null) {
                        try {
                            $this->financeGateway->updateExpense($record->transaction_id, $expenseData);
                        } catch (\Throwable) {
                            $txId = $this->financeGateway->recordExpense($expenseData);
                            $record->update(['transaction_id' => $txId]);
                        }
                    } else {
                        $txId = $this->financeGateway->recordExpense($expenseData);
                        if ($txId !== null) {
                            $record->update(['transaction_id' => $txId]);
                        }
                    }
                }
            } elseif ($record->transaction_id !== null) {
                try {
                    $this->financeGateway->deleteExpense($record->transaction_id);
                } catch (\Throwable) {
                }
                $record->update(['transaction_id' => null]);
            }

            // Recompute linked MaintenancePlan if any
            if ($record->maintenance_plan_id !== null) {
                $plan = MaintenancePlan::with('asset')
                    ->where('household_id', $record->household_id)
                    ->where('id', $record->maintenance_plan_id)
                    ->first();

                if ($plan !== null) {
                    $oldNextDueOn = $plan->next_due_on?->toDateString();
                    $tz = app(HouseholdContext::class)->currentOrNull()?->timezone ?: 'Asia/Jakarta';

                    $latest = ServiceRecord::where('household_id', $record->household_id)
                        ->where('maintenance_plan_id', $plan->id)
                        ->orderByDesc('performed_on')
                        ->first();

                    if ($latest !== null) {
                        $plan->last_done_on = $latest->performed_on;
                        $plan->last_done_meter = $latest->meter_reading;
                        $plan->next_due_on = $plan->calculateNextDueDate($latest->performed_on, $tz);
                        if ($latest->meter_reading !== null) {
                            $plan->next_due_meter = $plan->calculateNextDueMeter($latest->meter_reading);
                        }
                        $plan->save();

                        if ($plan->add_to_finance_plan && $oldNextDueOn !== $plan->next_due_on?->toDateString()) {
                            try {
                                $this->financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                            } catch (\Throwable) {
                            }

                            if ($plan->is_active && $plan->estimated_cost && $plan->next_due_on) {
                                $catId = $this->financeGateway->defaultCategoryId('asset_maintenance') ?? '';
                                if ($catId !== '') {
                                    $this->financeGateway->upsertPlannedExpense(new PlannedExpenseData(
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
                        }
                    }
                }
            }

            return $record;
        });
    }
}
