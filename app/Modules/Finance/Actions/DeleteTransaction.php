<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Modules\Finance\Events\TransactionDeleted;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use Illuminate\Support\Facades\DB;

final class DeleteTransaction
{
    public function __construct(
        private readonly AccountBalanceService $balanceService,
    ) {
    }

    public function execute(Transaction $transaction): void
    {
        $txId = $transaction->id;
        $accId = $transaction->account_id;
        $toAccId = $transaction->to_account_id;
        $plannedId = $transaction->planned_item_id;
        $catId = $transaction->category_id;

        DB::transaction(function () use ($transaction, $txId, $accId, $toAccId, $plannedId, $catId): void {
            $transaction->delete();

            $accountsToBust = array_values(array_unique(array_filter([
                $accId,
                $toAccId,
            ])));

            DB::afterCommit(function () use ($accountsToBust, $txId, $accId, $toAccId, $plannedId, $catId): void {
                if ($accountsToBust !== []) {
                    $this->balanceService->bustCache(...$accountsToBust);
                }

                TransactionDeleted::dispatch($txId, $accId, $toAccId, $plannedId, $catId);
            });
        });
    }
}
