<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Models\Household;
use App\Core\Support\Period;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\AllocationPlan;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use Illuminate\Support\Facades\DB;

final class AllocationService
{
    /**
     * Calculates the full 5-allocation summary for a household and period.
     *
     * @return array{
     *     plan: AllocationPlan|null,
     *     income_base: int,
     *     unallocated_target: int,
     *     debt_ratio: float|null,
     *     debt_ratio_warning: bool,
     *     allocations: array<string, array{
     *         key: string,
     *         label: string,
     *         bps: int,
     *         percentage: float,
     *         target: int,
     *         used: int,
     *         remaining: int,
     *     }>
     * }
     */
    public function getAllocationSummary(Household $household, string $periodKey): array
    {
        $resolver = PeriodResolver::for($household);
        $period = $resolver->fromKey($periodKey);

        $plan = AllocationPlan::query()
            ->where('household_id', $household->id)
            ->where('period', $periodKey)
            ->first();

        $incomeBase = $plan !== null ? $plan->income_base : 0;

        $categories = [
            AllocationCategory::Living,
            AllocationCategory::Tertiary,
            AllocationCategory::Debt,
            AllocationCategory::Savings,
            AllocationCategory::Social,
        ];

        $usedMap = $this->calculateAllUsedAmounts($household, $period);

        $allocationsData = [];
        $totalTarget = 0;

        foreach ($categories as $cat) {
            $bps = match ($cat) {
                AllocationCategory::Living => $plan !== null ? $plan->living_bps : 0,
                AllocationCategory::Tertiary => $plan !== null ? $plan->tertiary_bps : 0,
                AllocationCategory::Debt => $plan !== null ? $plan->debt_bps : 0,
                AllocationCategory::Savings => $plan !== null ? $plan->savings_bps : 0,
                AllocationCategory::Social => $plan !== null ? $plan->social_bps : 0,
            };

            $target = (int) floor(($incomeBase * $bps) / 10000);
            $totalTarget += $target;

            $used = $usedMap[$cat->value] ?? 0;
            $remaining = $target - $used;

            $allocationsData[$cat->value] = [
                'key' => $cat->value,
                'label' => $cat->label(),
                'bps' => $bps,
                'percentage' => $bps / 100,
                'target' => $target,
                'used' => $used,
                'remaining' => $remaining,
            ];
        }

        $unallocatedTarget = max(0, $incomeBase - $totalTarget);

        // Debt ratio calculation (US-FIN-04A AC5)
        $debtRatio = null;
        $debtRatioWarning = false;

        if ($incomeBase > 0) {
            $totalDebtPlanInPeriod = (int) PlannedItem::query()
                ->where('household_id', $household->id)
                ->where('period', $periodKey)
                ->where('direction', Direction::Expense)
                ->whereNotIn('status', [PlannedStatus::Cancelled, PlannedStatus::Skipped])
                ->whereHas('category', function ($q) {
                    $q->where('default_allocation', AllocationCategory::Debt->value)
                        ->orWhere('system_key', 'loan_installment');
                })
                ->sum('amount');

            $debtRatio = round(($totalDebtPlanInPeriod / $incomeBase) * 100, 1);
            $debtRatioWarning = $debtRatio > 30.0;
        }

        return [
            'plan' => $plan,
            'income_base' => $incomeBase,
            'unallocated_target' => $unallocatedTarget,
            'debt_ratio' => $debtRatio,
            'debt_ratio_warning' => $debtRatioWarning,
            'allocations' => $allocationsData,
        ];
    }

    /**
     * Calculates the actual used/placed amount for an allocation category in a period.
     * BR-FIN-032: Expenses with allocation snapshot (or split category defaults) + net savings transfers.
     */
    public function calculateUsedAmount(Household $household, AllocationCategory $category, Period $period): int
    {
        $all = $this->calculateAllUsedAmounts($household, $period);

        return $all[$category->value] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    private function calculateAllUsedAmounts(Household $household, Period $period): array
    {
        $startDate = $period->start->toDateString();
        $endDate = $period->end->toDateString();

        $totals = [];

        // 1. Non-split expense transactions grouped by allocation snapshot
        $nonSplitRows = Transaction::query()
            ->select('allocation', DB::raw('SUM(amount) as total'))
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Expense)
            ->whereNotNull('allocation')
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->whereDoesntHave('splits')
            ->groupBy('allocation')
            ->get();

        foreach ($nonSplitRows as $row) {
            $rawAlloc = $row->getRawOriginal('allocation');
            if (is_string($rawAlloc) && $rawAlloc !== '') {
                $totals[$rawAlloc] = ($totals[$rawAlloc] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        // 2. Split expense transactions grouped by split category default_allocation (fallback to parent allocation)
        $splitRows = TransactionSplit::query()
            ->join('fin_transactions', 'fin_transactions.id', '=', 'fin_transaction_splits.transaction_id')
            ->leftJoin('fin_categories', 'fin_categories.id', '=', 'fin_transaction_splits.category_id')
            ->selectRaw('COALESCE(fin_categories.default_allocation, fin_transactions.allocation) as effective_allocation, SUM(fin_transaction_splits.amount) as total')
            ->where('fin_transactions.household_id', $household->id)
            ->where('fin_transactions.type', TransactionType::Expense->value)
            ->whereBetween('fin_transactions.occurred_on', [$startDate, $endDate])
            ->whereNull('fin_transactions.deleted_at')
            ->groupBy(DB::raw('COALESCE(fin_categories.default_allocation, fin_transactions.allocation)'))
            ->get();

        foreach ($splitRows as $row) {
            $alloc = $row->getAttribute('effective_allocation');
            if (is_string($alloc) && $alloc !== '') {
                $totals[$alloc] = ($totals[$alloc] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        // 3. Net savings transfers for Savings allocation
        $savingsTransferRow = Transaction::query()
            ->selectRaw('
                SUM(CASE WHEN allocation_reversal_of_id IS NULL THEN amount ELSE 0 END) as transfers,
                SUM(CASE WHEN allocation_reversal_of_id IS NOT NULL THEN amount ELSE 0 END) as reversals
            ')
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Transfer)
            ->where('allocation', AllocationCategory::Savings)
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->first();

        $netSavings = max(
            0,
            (int) ($savingsTransferRow?->getAttribute('transfers') ?? 0)
            - (int) ($savingsTransferRow?->getAttribute('reversals') ?? 0)
        );
        $totals[AllocationCategory::Savings->value] = ($totals[AllocationCategory::Savings->value] ?? 0) + $netSavings;

        return $totals;
    }
}
