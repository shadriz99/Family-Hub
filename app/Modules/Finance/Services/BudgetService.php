<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Models\Household;
use App\Core\Support\Period;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\BudgetThresholdReached;
use App\Modules\Finance\Models\AllocationPlan;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class BudgetService
{
    /**
     * Get total income for the period (actual income or fallback to allocation plan income base).
     */
    public function getTotalIncome(Household $household, Period $period): int
    {
        $actual = (int) Transaction::query()
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Income)
            ->whereBetween('occurred_on', [
                $period->start->toDateString(),
                $period->end->toDateString(),
            ])
            ->sum('amount');

        if ($actual > 0) {
            return $actual;
        }

        $plan = AllocationPlan::query()
            ->where('household_id', $household->id)
            ->where('period', $period->key)
            ->first();

        return $plan !== null ? $plan->income_base : 0;
    }

    /**
     * Get budget rows for parent expense categories in the given period.
     *
     * @return Collection<int, array{
     *     category: Category,
     *     budget: Budget|null,
     *     budget_percentage: int,
     *     budget_amount: int,
     *     spent_amount: int,
     *     remaining_amount: int,
     *     percentage: float,
     *     used_percentage: float,
     * }>
     */
    public function getBudgetSummary(Household $household, string $periodKey): Collection
    {
        $resolver = PeriodResolver::for($household);
        $period = $resolver->fromKey($periodKey);
        $totalIncome = $this->getTotalIncome($household, $period);

        $parentCategories = Category::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->where('type', CategoryType::Expense)
            ->where(static function ($q): void {
                $q->whereNull('system_key')
                    ->orWhereNotIn('system_key', ['balance_adjustment', 'loan_disbursement_out']);
            })
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $budgets = Budget::query()
            ->where('household_id', $household->id)
            ->where('period', $periodKey)
            ->get()
            ->keyBy('category_id');

        $spentByParent = $this->calculateSpentByParentCategories($household, $parentCategories, $period);

        return $parentCategories->map(function (Category $category) use ($budgets, $totalIncome, $spentByParent): array {
            $budget = $budgets->get($category->id);
            $budgetPercentage = $budget ? $budget->percentage : 0;

            if ($budgetPercentage > 0 && $totalIncome > 0) {
                $budgetAmount = (int) floor(($totalIncome * $budgetPercentage) / 100);
            } else {
                $budgetAmount = $budget ? $budget->amount : 0;
            }

            $spentAmount = $spentByParent[$category->id] ?? 0;
            $remaining = $budgetAmount - $spentAmount;
            $percentage = $budgetAmount > 0 ? round(($spentAmount / $budgetAmount) * 100, 1) : 0.0;

            return [
                'category' => $category,
                'budget' => $budget,
                'budget_percentage' => $budgetPercentage,
                'budget_amount' => $budgetAmount,
                'spent_amount' => $spentAmount,
                'remaining_amount' => $remaining,
                'percentage' => $percentage,
                'used_percentage' => $percentage,
            ];
        });
    }

    /**
     * Pre-aggregates spent amounts for all parent categories (including their children and splits)
     * in 2 aggregate SQL queries instead of N+1 per category.
     *
     * @param Collection<int, Category> $parentCategories
     * @return array<string, int> Map of parent_category_id => spent_amount
     */
    private function calculateSpentByParentCategories(
        Household $household,
        Collection $parentCategories,
        Period $period
    ): array {
        if ($parentCategories->isEmpty()) {
            return [];
        }

        $parentIds = $parentCategories->pluck('id')->all();
        $catToParent = [];
        foreach ($parentIds as $pid) {
            $catToParent[$pid] = $pid;
        }

        $children = Category::query()
            ->where('household_id', $household->id)
            ->whereIn('parent_id', $parentIds)
            ->get(['id', 'parent_id']);

        foreach ($children as $child) {
            if ($child->parent_id !== null) {
                $catToParent[$child->id] = $child->parent_id;
            }
        }

        $allCategoryIds = array_keys($catToParent);
        $startDate = $period->start->toDateString();
        $endDate = $period->end->toDateString();

        $spentByParent = [];

        // Query 1: Direct non-split expenses grouped by category_id
        $directRows = Transaction::query()
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->where('household_id', $household->id)
            ->whereIn('category_id', $allCategoryIds)
            ->where('type', TransactionType::Expense)
            ->whereNull('planned_item_id')
            ->whereDoesntHave('splits')
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->groupBy('category_id')
            ->get();

        foreach ($directRows as $row) {
            $catId = (string) $row->getAttribute('category_id');
            $parentId = $catToParent[$catId] ?? null;
            if ($parentId !== null) {
                $spentByParent[$parentId] = ($spentByParent[$parentId] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        // Query 2: Split expenses grouped by split category_id
        $splitRows = TransactionSplit::query()
            ->join('fin_transactions', 'fin_transactions.id', '=', 'fin_transaction_splits.transaction_id')
            ->select('fin_transaction_splits.category_id', DB::raw('SUM(fin_transaction_splits.amount) as total'))
            ->where('fin_transactions.household_id', $household->id)
            ->whereIn('fin_transaction_splits.category_id', $allCategoryIds)
            ->where('fin_transactions.type', TransactionType::Expense->value)
            ->whereNull('fin_transactions.planned_item_id')
            ->whereNull('fin_transactions.deleted_at')
            ->whereBetween('fin_transactions.occurred_on', [$startDate, $endDate])
            ->groupBy('fin_transaction_splits.category_id')
            ->get();

        foreach ($splitRows as $row) {
            $catId = (string) $row->getAttribute('category_id');
            $parentId = $catToParent[$catId] ?? null;
            if ($parentId !== null) {
                $spentByParent[$parentId] = ($spentByParent[$parentId] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        return $spentByParent;
    }

    /**
     * BR-FIN-030: Spent = Σ expense kategori tsb + sub-kategorinya dalam periode,
     * TANPA transaksi yang memiliki planned_item_id.
     */
    public function calculateSpent(Category $category, Period $period): int
    {
        $categoryIds = [$category->id];
        $childIds = Category::query()
            ->where('parent_id', $category->id)
            ->pluck('id')
            ->all();

        $allIds = array_merge($categoryIds, $childIds);

        $directSum = (int) Transaction::query()
            ->whereIn('category_id', $allIds)
            ->where('type', TransactionType::Expense)
            ->whereNull('planned_item_id')
            ->whereDoesntHave('splits')
            ->whereBetween('occurred_on', [
                $period->start->toDateString(),
                $period->end->toDateString(),
            ])
            ->sum('amount');

        $splitSum = (int) TransactionSplit::query()
            ->whereIn('category_id', $allIds)
            ->whereHas('transaction', function ($q) use ($period): void {
                $q->where('type', TransactionType::Expense)
                    ->whereNull('planned_item_id')
                    ->whereBetween('occurred_on', [
                        $period->start->toDateString(),
                        $period->end->toDateString(),
                    ]);
            })
            ->sum('amount');

        return $directSum + $splitSum;
    }

    /**
     * Checks and sends 80% and 100% threshold alerts.
     * BR-FIN-031: Sent once per threshold per period per category;
     * reset if budget is increased so that percentage drops below threshold.
     */
    public function checkThresholds(Budget $budget): void
    {
        $resolver = PeriodResolver::for($budget->household);
        $period = $resolver->fromKey($budget->period);

        $effectiveLimit = $budget->amount;
        if ($budget->percentage > 0) {
            $totalIncome = $this->getTotalIncome($budget->household, $period);
            if ($totalIncome > 0) {
                $effectiveLimit = (int) floor(($totalIncome * $budget->percentage) / 100);
            }
        }

        if ($effectiveLimit <= 0) {
            return;
        }

        $spent = $this->calculateSpent($budget->category, $period);
        $ratio = $spent / $effectiveLimit;

        // Reset if ratio drops below threshold
        if ($ratio < 0.80 && $budget->alert_80_sent_at !== null) {
            $budget->alert_80_sent_at = null;
            $budget->save();
        }

        if ($ratio < 1.00 && $budget->alert_100_sent_at !== null) {
            $budget->alert_100_sent_at = null;
            $budget->save();
        }

        // Trigger 80% alert
        if ($ratio >= 0.80 && $budget->alert_80_sent_at === null) {
            $budget->alert_80_sent_at = CarbonImmutable::now();
            $budget->save();
            BudgetThresholdReached::dispatch($budget->id, 80);
        }

        // Trigger 100% alert
        if ($ratio >= 1.00 && $budget->alert_100_sent_at === null) {
            $budget->alert_100_sent_at = CarbonImmutable::now();
            $budget->save();
            BudgetThresholdReached::dispatch($budget->id, 100);
        }
    }

    /**
     * Copy budgets from previous period for any parent category missing a budget in target period.
     *
     * @return int Number of budgets copied
     */
    public function copyFromPreviousPeriod(Household $household, string $targetPeriod, string $previousPeriod): int
    {
        return DB::transaction(function () use ($household, $targetPeriod, $previousPeriod): int {
            $prevBudgets = Budget::query()
                ->where('household_id', $household->id)
                ->where('period', $previousPeriod)
                ->get();

            $copied = 0;
            foreach ($prevBudgets as $prev) {
                $exists = Budget::query()
                    ->where('household_id', $household->id)
                    ->where('category_id', $prev->category_id)
                    ->where('period', $targetPeriod)
                    ->exists();

                if (! $exists) {
                    $newBudget = new Budget();
                    $newBudget->household_id = $household->id;
                    $newBudget->category_id = $prev->category_id;
                    $newBudget->period = $targetPeriod;
                    $newBudget->percentage = $prev->percentage;
                    $newBudget->amount = $prev->amount;
                    $newBudget->save();

                    $copied++;
                }
            }

            return $copied;
        });
    }
}
