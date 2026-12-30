<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionDeleted;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Events\TransactionUpdated;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use App\Modules\Finance\Services\AccountBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class UpdateTransaction
{
    public function __construct(
        private readonly AccountBalanceService $balanceService,
    ) {
    }

    /**
     * Updates an existing transaction, syncing splits and optional transfer admin fee linkage.
     *
     * @param array{
     *     type: TransactionType,
     *     account_id: string,
     *     to_account_id?: string|null,
     *     category_id?: string|null,
     *     amount: int,
     *     occurred_on: CarbonImmutable,
     *     payee?: string|null,
     *     note?: string|null,
     *     planned_item_id?: string|null,
     *     allocation?: AllocationCategory|null,
     *     allocation_detail?: string|null,
     *     splits?: list<array{category_id: string, amount: int, notes: string|null}>,
     *     admin_fee?: int|null,
     * } $data
     */
    public function execute(Transaction $transaction, array $data, ?User $actor = null): Transaction
    {
        $oldAccountId = $transaction->account_id;
        $oldToAccountId = $transaction->to_account_id;
        $oldPlannedItemId = $transaction->planned_item_id;
        $oldCategoryId = $transaction->category_id;

        $type = $data['type'];
        $toAccountId = $type === TransactionType::Transfer ? ($data['to_account_id'] ?? null) : null;
        $categoryId = $type === TransactionType::Transfer ? null : ($data['category_id'] ?? null);
        $splits = $type === TransactionType::Expense ? ($data['splits'] ?? []) : [];
        $hasAdminFeeKey = array_key_exists('admin_fee', $data);
        $adminFee = $type === TransactionType::Transfer ? ($data['admin_fee'] ?? null) : null;

        return DB::transaction(function () use (
            $transaction,
            $data,
            $actor,
            $oldAccountId,
            $oldToAccountId,
            $oldPlannedItemId,
            $oldCategoryId,
            $type,
            $toAccountId,
            $categoryId,
            $splits,
            $hasAdminFeeKey,
            $adminFee
        ): Transaction {
            $transaction->type = $type;
            $transaction->account_id = $data['account_id'];
            $transaction->to_account_id = $toAccountId;
            $transaction->category_id = $categoryId;
            $transaction->amount = $data['amount'];
            $transaction->occurred_on = $data['occurred_on'];
            $transaction->payee = isset($data['payee']) && trim($data['payee']) !== '' ? trim($data['payee']) : null;
            $transaction->note = isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null;
            if (array_key_exists('planned_item_id', $data)) {
                $transaction->planned_item_id = $data['planned_item_id'];
            }
            $transaction->allocation = $data['allocation'] ?? null;
            $transaction->allocation_detail = isset($data['allocation_detail']) && trim($data['allocation_detail']) !== ''
                ? trim($data['allocation_detail'])
                : null;
            $transaction->updated_by = $actor?->id;
            $transaction->save();

            // Sync splits cleanly
            $transaction->splits()->delete();
            if ($splits !== []) {
                foreach ($splits as $splitItem) {
                    TransactionSplit::create([
                        'household_id' => $transaction->household_id,
                        'transaction_id' => $transaction->id,
                        'category_id' => $splitItem['category_id'],
                        'amount' => $splitItem['amount'],
                        'notes' => $splitItem['notes'] !== null && trim($splitItem['notes']) !== ''
                            ? trim($splitItem['notes'])
                            : null,
                    ]);
                }
            }

            // Sync linked transfer admin fee transaction if applicable
            $createdFeeId = null;
            /** @var array{id: string, oldAccountId: string, oldCategoryId: string|null}|null $updatedFee */
            $updatedFee = null;
            /** @var array{id: string, accountId: string, categoryId: string|null}|null $deletedFee */
            $deletedFee = null;
            $extraAccounts = [];

            if ($hasAdminFeeKey || $type !== TransactionType::Transfer) {
                $existingFee = Transaction::query()
                    ->where('household_id', $transaction->household_id)
                    ->where('related_transaction_id', $transaction->id)
                    ->first();

                if ($type === TransactionType::Transfer && $adminFee !== null && $adminFee > 0) {
                    if ($existingFee !== null) {
                        $oldFeeAccId = $existingFee->account_id;
                        $oldFeeCatId = $existingFee->category_id;
                        $extraAccounts[] = $oldFeeAccId;

                        $existingFee->account_id = $transaction->account_id;
                        $existingFee->amount = $adminFee;
                        $existingFee->occurred_on = $transaction->occurred_on;
                        $existingFee->updated_by = $actor?->id;
                        $existingFee->save();

                        $updatedFee = [
                            'id' => $existingFee->id,
                            'oldAccountId' => $oldFeeAccId,
                            'oldCategoryId' => $oldFeeCatId,
                        ];
                    } else {
                        $feeCategory = Category::query()
                            ->where('household_id', $transaction->household_id)
                            ->where('system_key', 'bank_fee')
                            ->first();

                        if ($feeCategory !== null) {
                            $feeTx = new Transaction();
                            $feeTx->household_id = $transaction->household_id;
                            $feeTx->type = TransactionType::Expense;
                            $feeTx->account_id = $transaction->account_id;
                            $feeTx->category_id = $feeCategory->id;
                            $feeTx->amount = $adminFee;
                            $feeTx->occurred_on = $transaction->occurred_on;
                            $feeTx->note = 'Biaya Admin Transfer';
                            $feeTx->related_transaction_id = $transaction->id;
                            $feeTx->allocation = AllocationCategory::Living;
                            $feeTx->created_by = $actor?->id;
                            $feeTx->save();

                            $createdFeeId = $feeTx->id;
                        }
                    }
                } elseif ($existingFee !== null && $hasAdminFeeKey) {
                    $extraAccounts[] = $existingFee->account_id;
                    $deletedFee = [
                        'id' => $existingFee->id,
                        'accountId' => $existingFee->account_id,
                        'categoryId' => $existingFee->category_id,
                    ];
                    $existingFee->delete();
                }
            }

            $accountsToBust = array_values(array_unique(array_filter([
                $oldAccountId,
                $oldToAccountId,
                $transaction->account_id,
                $transaction->to_account_id,
                ...$extraAccounts,
            ])));
            $txId = $transaction->id;

            DB::afterCommit(function () use (
                $accountsToBust,
                $txId,
                $oldAccountId,
                $oldToAccountId,
                $oldPlannedItemId,
                $oldCategoryId,
                $createdFeeId,
                $updatedFee,
                $deletedFee
            ): void {
                if ($accountsToBust !== []) {
                    $this->balanceService->bustCache(...$accountsToBust);
                }

                TransactionUpdated::dispatch(
                    $txId,
                    $oldAccountId,
                    $oldToAccountId,
                    $oldPlannedItemId,
                    $oldCategoryId
                );

                if ($createdFeeId !== null) {
                    TransactionRecorded::dispatch($createdFeeId);
                }

                if ($updatedFee !== null) {
                    TransactionUpdated::dispatch(
                        $updatedFee['id'],
                        $updatedFee['oldAccountId'],
                        null,
                        null,
                        $updatedFee['oldCategoryId']
                    );
                }

                if ($deletedFee !== null) {
                    TransactionDeleted::dispatch(
                        $deletedFee['id'],
                        $deletedFee['accountId'],
                        null,
                        null,
                        $deletedFee['categoryId']
                    );
                }
            });

            return $transaction;
        });
    }
}
