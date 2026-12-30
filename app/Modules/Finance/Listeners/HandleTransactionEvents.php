<?php

declare(strict_types=1);

namespace App\Modules\Finance\Listeners;

use App\Core\Support\HouseholdContext;
use App\Core\Support\HouseholdScope;
use App\Core\Support\PeriodResolver;
use App\Models\User;
use App\Modules\Finance\Actions\RecomputePlannedItem;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionDeleted;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Events\TransactionUpdated;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Notifications\PartnerTransactionNotification;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\BudgetService;
use App\Modules\Finance\Services\FinanceReminderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use InvalidArgumentException;

final class HandleTransactionEvents implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private readonly AccountBalanceService $balanceService,
        private readonly RecomputePlannedItem $recomputePlannedItem,
        private readonly BudgetService $budgetService,
        private readonly FinanceReminderService $reminderService,
        private readonly HouseholdContext $householdContext,
    ) {
    }

    public function onRecorded(TransactionRecorded $event): void
    {
        $tx = Transaction::withoutGlobalScope(HouseholdScope::class)
            ->with(['household', 'category.parent'])
            ->find($event->transactionId);

        if ($tx === null) {
            return;
        }

        $this->householdContext->runInContext($tx->household, function () use ($tx): void {
            // 1. Invalidate account caches
            $this->balanceService->bustCache($tx->account_id);
            if ($tx->to_account_id !== null) {
                $this->balanceService->bustCache($tx->to_account_id);
            }

            // 2. Recompute planned item if attached
            if ($tx->planned_item_id !== null) {
                $plannedItem = PlannedItem::query()->find($tx->planned_item_id);
                if ($plannedItem !== null) {
                    $updatedItem = $this->recomputePlannedItem->execute($plannedItem);
                    $this->reminderService->scheduleForItem($updatedItem);
                }
            }

            // 3. Check budget thresholds if expense
            if ($tx->type === TransactionType::Expense && $tx->category_id !== null && $tx->planned_item_id === null) {
                $this->checkBudgetForCategory($tx, $tx->category_id);
            }

            // 4. Partner notification (BR-FIN-051)
            $this->notifyPartner($tx);
        });
    }

    public function onUpdated(TransactionUpdated $event): void
    {
        $tx = Transaction::withoutGlobalScope(HouseholdScope::class)
            ->with(['household', 'category.parent'])
            ->find($event->transactionId);

        if ($tx === null) {
            return;
        }

        $this->householdContext->runInContext($tx->household, function () use ($tx, $event): void {
            $this->balanceService->bustCache($tx->account_id);
            if ($tx->to_account_id !== null) {
                $this->balanceService->bustCache($tx->to_account_id);
            }
            if ($event->oldAccountId !== null) {
                $this->balanceService->bustCache($event->oldAccountId);
            }
            if ($event->oldToAccountId !== null) {
                $this->balanceService->bustCache($event->oldToAccountId);
            }

            if ($tx->planned_item_id !== null) {
                $plannedItem = PlannedItem::query()->find($tx->planned_item_id);
                if ($plannedItem !== null) {
                    $updatedItem = $this->recomputePlannedItem->execute($plannedItem);
                    $this->reminderService->scheduleForItem($updatedItem);
                }
            }

            if ($event->oldPlannedItemId !== null && $event->oldPlannedItemId !== $tx->planned_item_id) {
                $oldPlannedItem = PlannedItem::query()->find($event->oldPlannedItemId);
                if ($oldPlannedItem !== null) {
                    $updatedOldItem = $this->recomputePlannedItem->execute($oldPlannedItem);
                    $this->reminderService->scheduleForItem($updatedOldItem);
                }
            }

            if ($tx->type === TransactionType::Expense && $tx->category_id !== null && $tx->planned_item_id === null) {
                $this->checkBudgetForCategory($tx, $tx->category_id);
            }

            if ($event->oldCategoryId !== null && $event->oldCategoryId !== $tx->category_id) {
                $this->checkBudgetForCategory($tx, $event->oldCategoryId);
            }
        });
    }

    public function onDeleted(TransactionDeleted $event): void
    {
        $this->balanceService->bustCache($event->accountId);
        if ($event->toAccountId !== null) {
            $this->balanceService->bustCache($event->toAccountId);
        }

        $tx = Transaction::withoutGlobalScope(HouseholdScope::class)
            ->withTrashed()
            ->with('household')
            ->find($event->transactionId);

        if ($tx === null) {
            if ($event->plannedItemId !== null) {
                $plannedItem = PlannedItem::withoutGlobalScope(HouseholdScope::class)
                    ->with('household')
                    ->find($event->plannedItemId);
                if ($plannedItem !== null) {
                    $this->householdContext->runInContext($plannedItem->household, function () use ($plannedItem): void {
                        $updatedItem = $this->recomputePlannedItem->execute($plannedItem);
                        $this->reminderService->scheduleForItem($updatedItem);
                    });
                }
            }

            return;
        }

        $this->householdContext->runInContext($tx->household, function () use ($tx, $event): void {
            if ($event->plannedItemId !== null) {
                $plannedItem = PlannedItem::query()->find($event->plannedItemId);
                if ($plannedItem !== null) {
                    $updatedItem = $this->recomputePlannedItem->execute($plannedItem);
                    $this->reminderService->scheduleForItem($updatedItem);
                }
            }

            if ($event->categoryId !== null && $event->plannedItemId === null && $tx->type === TransactionType::Expense) {
                $this->checkBudgetForCategory($tx, $event->categoryId);
            }
        });
    }

    private function checkBudgetForCategory(Transaction $tx, ?string $categoryId = null): void
    {
        $targetCatId = $categoryId ?? $tx->category_id;
        if ($targetCatId === null) {
            return;
        }

        $category = $tx->category_id === $targetCatId && $tx->category !== null
            ? $tx->category
            : Category::withTrashed()->with('parent')->find($targetCatId);

        if ($category === null) {
            return;
        }

        $parent = $category->parent ?? $category;

        try {
            $periodKey = PeriodResolver::for($tx->household)->forDate($tx->occurred_on)->key;
        } catch (InvalidArgumentException) {
            return;
        }

        $budgets = Budget::query()
            ->where('household_id', $tx->household_id)
            ->where('category_id', $parent->id)
            ->where('period', $periodKey)
            ->with(['category', 'household'])
            ->get();

        foreach ($budgets as $budget) {
            $this->budgetService->checkThresholds($budget);
        }
    }

    private function notifyPartner(Transaction $tx): void
    {
        if ($tx->created_by === null) {
            return;
        }

        $creator = User::query()->find($tx->created_by);
        if ($creator === null) {
            return;
        }

        $household = $tx->household;
        $partnerMembers = $household->members()
            ->where('user_id', '!=', $creator->id)
            ->with('user')
            ->get();

        foreach ($partnerMembers as $member) {
            $partnerUser = $member->user;
            if ($partnerUser !== null && $partnerUser->notify_push) {
                $partnerUser->notify(new PartnerTransactionNotification($tx, $creator));
            }
        }
    }
}
