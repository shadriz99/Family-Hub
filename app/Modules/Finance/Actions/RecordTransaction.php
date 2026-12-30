<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Core\Models\Household;
use App\Models\User;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use App\Modules\Finance\Services\AccountBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class RecordTransaction
{
    public function __construct(
        private readonly AccountBalanceService $balanceService,
    ) {
    }

    /**
     * Records a new transaction (with optional splits or linked transfer admin fee).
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
    public function execute(Household $household, array $data, ?User $actor = null): Transaction
    {
        $type = $data['type'];
        $toAccountId = $type === TransactionType::Transfer ? ($data['to_account_id'] ?? null) : null;
        $categoryId = $type === TransactionType::Transfer ? null : ($data['category_id'] ?? null);
        $splits = $type === TransactionType::Expense ? ($data['splits'] ?? []) : [];
        $adminFee = $type === TransactionType::Transfer ? ($data['admin_fee'] ?? null) : null;

        return DB::transaction(function () use ($household, $data, $actor, $type, $toAccountId, $categoryId, $splits, $adminFee): Transaction {
            $transaction = new Transaction();
            $transaction->household_id = $household->id;
            $transaction->type = $type;
            $transaction->account_id = $data['account_id'];
            $transaction->to_account_id = $toAccountId;
            $transaction->category_id = $categoryId;
            $transaction->amount = $data['amount'];
            $transaction->occurred_on = $data['occurred_on'];
            $transaction->payee = isset($data['payee']) && trim($data['payee']) !== '' ? trim($data['payee']) : null;
            $transaction->note = isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null;
            $transaction->planned_item_id = $data['planned_item_id'] ?? null;
            $transaction->allocation = $data['allocation'] ?? null;
            $transaction->allocation_detail = isset($data['allocation_detail']) && trim($data['allocation_detail']) !== ''
                ? trim($data['allocation_detail'])
                : null;
            $transaction->created_by = $actor?->id;
            $transaction->save();

            if ($splits !== []) {
                foreach ($splits as $splitItem) {
                    TransactionSplit::create([
                        'household_id' => $household->id,
                        'transaction_id' => $transaction->id,
                        'category_id' => $splitItem['category_id'],
                        'amount' => $splitItem['amount'],
                        'notes' => $splitItem['notes'] !== null && trim($splitItem['notes']) !== ''
                            ? trim($splitItem['notes'])
                            : null,
                    ]);
                }
            }

            $feeTx = null;
            if ($type === TransactionType::Transfer && $adminFee !== null && $adminFee > 0) {
                $feeCategory = Category::query()
                    ->where('household_id', $household->id)
                    ->where('system_key', 'bank_fee')
                    ->first();

                if ($feeCategory !== null) {
                    $feeTx = new Transaction();
                    $feeTx->household_id = $household->id;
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
                }
            }

            $accountsToBust = array_values(array_unique(array_filter([
                $transaction->account_id,
                $transaction->to_account_id,
            ])));
            $txId = $transaction->id;
            $feeTxId = $feeTx?->id;

            DB::afterCommit(function () use ($accountsToBust, $txId, $feeTxId): void {
                if ($accountsToBust !== []) {
                    $this->balanceService->bustCache(...$accountsToBust);
                }

                TransactionRecorded::dispatch($txId);
                if ($feeTxId !== null) {
                    TransactionRecorded::dispatch($feeTxId);
                }
            });

            return $transaction;
        });
    }
}
