<?php

declare(strict_types=1);

namespace App\Modules\Asset\Actions;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\IssueStatus;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Models\Issue;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Models\ServiceRecord;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\PlannedExpenseData;
use Illuminate\Support\Facades\DB;

final class DeleteServiceRecord
{
    public function __construct(
        private readonly FinanceGateway $financeGateway,
    ) {
    }

    public function handle(ServiceRecord $record, bool $deleteExpenseTransaction = true): void
    {
        DB::transaction(function () use ($record, $deleteExpenseTransaction): void {
            $planId = $record->maintenance_plan_id;
            $issueId = $record->issue_id;
            $warrantyDocId = $record->service_warranty_document_id;
            $txId = $record->transaction_id;
            $householdId = $record->household_id;

            // 1. Hapus transaksi keuangan jika ada (tangani secara aman jika sudah dihapus di Finance)
            if ($deleteExpenseTransaction && $txId) {
                try {
                    $this->financeGateway->deleteExpense($txId);
                } catch (\Throwable) {
                    // Abaikan jika finance disabled / null gateway / transaksi sudah dihapus
                }
            }

            // 2. Soft delete service record
            $record->delete();

            // 3. Hapus dokumen garansi servis otomatis jika ada
            if ($warrantyDocId) {
                AssetDocument::where('household_id', $householdId)
                    ->where('id', $warrantyDocId)
                    ->delete();
            }

            // 4. Buka kembali laporan kerusakan jika sebelumnya diselesaikan oleh catatan servis ini
            if ($issueId) {
                $hasOtherServices = ServiceRecord::where('household_id', $householdId)
                    ->where('issue_id', $issueId)
                    ->exists();

                if (! $hasOtherServices) {
                    $issue = Issue::where('household_id', $householdId)
                        ->where('id', $issueId)
                        ->first();

                    if ($issue !== null
                        && $issue->status === IssueStatus::Resolved
                        && $issue->resolution_note === 'Diselesaikan melalui catatan servis'
                    ) {
                        $issue->update([
                            'status' => IssueStatus::Open,
                            'resolved_on' => null,
                            'resolution_note' => null,
                        ]);
                    }
                }
            }

            // 5. Hitung ulang rencana perawatan dari catatan tersisa (BR-AST-021)
            if ($planId) {
                $plan = MaintenancePlan::with('asset')
                    ->where('household_id', $householdId)
                    ->where('id', $planId)
                    ->first();

                if ($plan) {
                    $oldNextDueOn = $plan->next_due_on?->toDateString();
                    $tz = app(HouseholdContext::class)->currentOrNull()?->timezone ?: 'Asia/Jakarta';

                    $latestRemaining = ServiceRecord::where('maintenance_plan_id', $planId)
                        ->orderByDesc('performed_on')
                        ->first();

                    if ($latestRemaining) {
                        $plan->last_done_on = $latestRemaining->performed_on;
                        $plan->last_done_meter = $latestRemaining->meter_reading;
                        $plan->next_due_on = $plan->calculateNextDueDate($latestRemaining->performed_on, $tz);
                        if ($latestRemaining->meter_reading !== null) {
                            $plan->next_due_meter = $plan->calculateNextDueMeter($latestRemaining->meter_reading);
                        }
                    } else {
                        $plan->last_done_on = null;
                        $plan->last_done_meter = null;
                        $plan->next_due_on = $plan->calculateNextDueDate(null, $tz);
                        $plan->next_due_meter = $plan->calculateNextDueMeter(null);
                    }

                    $plan->save();

                    // Sinkronkan PlannedItem di Finance jika tanggal jatuh tempo berubah
                    if ($plan->add_to_finance_plan && $oldNextDueOn !== $plan->next_due_on?->toDateString()) {
                        try {
                            $this->financeGateway->cancelPlannedExpenses('asset_maintenance', $plan->id);
                        } catch (\Throwable) {
                        }

                        if ($plan->is_active && $plan->estimated_cost && $plan->next_due_on) {
                            $catId = $this->financeGateway->defaultCategoryId('asset_maintenance') ?? '';
                            if ($catId !== '') {
                                $assetName = $plan->asset->name ?? 'Aset';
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
        });
    }
}
