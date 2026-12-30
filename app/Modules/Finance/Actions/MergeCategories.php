<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Loan;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\RecurringBill;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MergeCategories
{
    /**
     * Merges source category into target category.
     * Moves all transactions, splits, planned items, recurring bills, loans, and budgets,
     * then archives the source category.
     */
    public function execute(Category $source, Category $target): void
    {
        if ($source->id === $target->id) {
            throw new InvalidArgumentException('Cannot merge category into itself.');
        }

        if ($source->household_id !== $target->household_id) {
            throw new InvalidArgumentException('Cannot merge categories across households.');
        }

        if ($source->isSystem()) {
            throw new InvalidArgumentException('System categories cannot be merged or deleted.');
        }

        if ($source->type !== $target->type) {
            throw new InvalidArgumentException('Cannot merge categories with different types.');
        }

        DB::transaction(function () use ($source, $target): void {
            // Reassign transactions & transaction splits
            Transaction::query()
                ->where('household_id', $source->household_id)
                ->where('category_id', $source->id)
                ->update(['category_id' => $target->id]);

            TransactionSplit::query()
                ->where('category_id', $source->id)
                ->update(['category_id' => $target->id]);

            // Reassign planned items, recurring bills, and loans
            PlannedItem::query()
                ->where('household_id', $source->household_id)
                ->where('category_id', $source->id)
                ->update(['category_id' => $target->id]);

            RecurringBill::query()
                ->where('household_id', $source->household_id)
                ->where('category_id', $source->id)
                ->update(['category_id' => $target->id]);

            Loan::query()
                ->where('household_id', $source->household_id)
                ->where('category_id', $source->id)
                ->update(['category_id' => $target->id]);

            // Reassign budgets: if target already has budget for same period, sum them; else move
            $sourceBudgets = Budget::query()
                ->where('household_id', $source->household_id)
                ->where('category_id', $source->id)
                ->get();

            foreach ($sourceBudgets as $sb) {
                $existing = Budget::query()
                    ->where('household_id', $source->household_id)
                    ->where('category_id', $target->id)
                    ->where('period', $sb->period)
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'amount' => $existing->amount + $sb->amount,
                        'percentage' => min(100, $existing->percentage + $sb->percentage),
                    ]);
                    $sb->delete();
                } else {
                    $sb->update(['category_id' => $target->id]);
                }
            }

            // If source has children, move children to target (or target's parent to prevent 3-level nesting)
            $newParentId = $target->parent_id ?? $target->id;
            Category::query()
                ->where('household_id', $source->household_id)
                ->where('parent_id', $source->id)
                ->where('id', '!=', $newParentId)
                ->update(['parent_id' => $newParentId]);

            // Archive the source category
            $source->archive();
        });
    }
}
