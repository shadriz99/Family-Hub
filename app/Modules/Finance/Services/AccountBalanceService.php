<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Models\Household;
use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class AccountBalanceService
{
    public const CACHE_PREFIX = 'fin:balance:';
    public const CACHE_TTL_SECONDS = 86400; // 24 hours

    /**
     * Get calculated balance for a given account (cached).
     */
    public function getBalance(Account|string $account): int
    {
        $accountId = $account instanceof Account ? $account->id : $account;
        $cacheKey = self::CACHE_PREFIX . $accountId;

        return (int) Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($account, $accountId): int {
            $accountModel = $account instanceof Account
                ? $account
                : Account::query()->find($accountId);

            if ($accountModel === null) {
                return 0;
            }

            return $this->computeBalance($accountModel);
        });
    }

    /**
     * Get historical balance for a given account as of the end of the given date (uncached).
     */
    public function getBalanceAsOf(Account|string $account, CarbonImmutable $date): int
    {
        $accountModel = $account instanceof Account
            ? $account
            : Account::query()->find($account);

        if ($accountModel === null) {
            return 0;
        }

        return $this->computeBalance($accountModel, $date);
    }

    /**
     * Batch-fetch balances for all accounts of a household, using cached entries where available
     * and computing uncached accounts with grouped aggregate queries.
     *
     * @return array<string, int> Map of account_id => balance
     */
    public function getBalancesForHousehold(Household $household, bool $includeArchived = false): array
    {
        $accountsQuery = Account::query()
            ->where('household_id', $household->id)
            ->orderBy('sort_order');

        if (! $includeArchived) {
            $accountsQuery->whereNull('archived_at');
        }

        $accounts = $accountsQuery->get();

        return $this->resolveBalancesForAccounts($household, $accounts);
    }

    /**
     * Returns active accounts with their balances plus operational, savings, and combined totals
     * without recalculating balances multiple times per request.
     *
     * @return array{
     *     accounts: Collection<int, array{account: Account, balance: int}>,
     *     operational: int,
     *     savings: int,
     *     combined: int,
     * }
     */
    public function getSummaryForHousehold(Household $household): array
    {
        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $balanceMap = $this->resolveBalancesForAccounts($household, $accounts);

        $operationalTypes = [
            AccountType::Cash,
            AccountType::Bank,
            AccountType::EWallet,
            AccountType::CreditCard,
        ];

        $operational = 0;
        $savings = 0;

        $accountRows = $accounts->map(static function (Account $account) use ($balanceMap, $operationalTypes, &$operational, &$savings): array {
            $balance = $balanceMap[$account->id] ?? $account->opening_balance;

            if ($account->include_in_total) {
                if (in_array($account->type, $operationalTypes, true)) {
                    $operational += $balance;
                } elseif ($account->type === AccountType::Savings) {
                    $savings += $balance;
                }
            }

            return [
                'account' => $account,
                'balance' => $balance,
            ];
        });

        return [
            'accounts' => $accountRows,
            'operational' => $operational,
            'savings' => $savings,
            'combined' => $operational + $savings,
        ];
    }

    /**
     * Invalidate cached balance for one or more accounts.
     */
    public function bustCache(string ...$accountIds): void
    {
        foreach ($accountIds as $id) {
            if ($id !== '') {
                Cache::forget(self::CACHE_PREFIX . $id);
            }
        }
    }

    /**
     * Operational balance: cash, bank, ewallet, credit_card (with include_in_total=true).
     * BR-FIN-005: credit_card negative balance reduces operational balance.
     */
    public function getOperationalBalance(Household $household): int
    {
        return $this->getSummaryForHousehold($household)['operational'];
    }

    /**
     * Savings balance: type savings (with include_in_total=true).
     */
    public function getSavingsBalance(Household $household): int
    {
        return $this->getSummaryForHousehold($household)['savings'];
    }

    /**
     * Total combined balance = operational + savings (BR-FIN-005).
     */
    public function getTotalCombinedBalance(Household $household): int
    {
        return $this->getSummaryForHousehold($household)['combined'];
    }

    /**
     * Computes a single account's balance with 1 conditional aggregate SQL query.
     */
    private function computeBalance(Account $account, ?CarbonImmutable $asOfDate = null): int
    {
        $accountId = $account->id;

        $query = Transaction::query()
            ->where(static function ($q) use ($accountId): void {
                $q->where('account_id', $accountId)
                    ->orWhere('to_account_id', $accountId);
            });

        if ($asOfDate !== null) {
            $query->where('occurred_on', '<=', $asOfDate->toDateString());
        }

        $row = $query->selectRaw(
            'COALESCE(SUM(CASE WHEN account_id = ? AND type = ? THEN amount ELSE 0 END), 0)
             - COALESCE(SUM(CASE WHEN account_id = ? AND type IN (?, ?) THEN amount ELSE 0 END), 0)
             + COALESCE(SUM(CASE WHEN to_account_id = ? AND type = ? THEN amount ELSE 0 END), 0) as net_delta',
            [
                $accountId,
                TransactionType::Income->value,
                $accountId,
                TransactionType::Expense->value,
                TransactionType::Transfer->value,
                $accountId,
                TransactionType::Transfer->value,
            ]
        )->first();

        $netDelta = (int) ($row?->getAttribute('net_delta') ?? 0);

        return $account->opening_balance + $netDelta;
    }

    /**
     * @param Collection<int, Account> $accounts
     * @return array<string, int>
     */
    private function resolveBalancesForAccounts(Household $household, Collection $accounts): array
    {
        $balances = [];
        /** @var array<string, Account> $uncached */
        $uncached = [];

        foreach ($accounts as $account) {
            $cached = Cache::get(self::CACHE_PREFIX . $account->id);
            if ($cached !== null) {
                $balances[$account->id] = (int) $cached;
            } else {
                $uncached[$account->id] = $account;
            }
        }

        if ($uncached === []) {
            return $balances;
        }

        $uncachedIds = array_keys($uncached);

        // 1. Primary account deltas (income - expense - transfer_out)
        $primaryRows = Transaction::query()
            ->where('household_id', $household->id)
            ->whereIn('account_id', $uncachedIds)
            ->selectRaw(
                'account_id,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0)
                 - COALESCE(SUM(CASE WHEN type IN (?, ?) THEN amount ELSE 0 END), 0) as delta',
                [
                    TransactionType::Income->value,
                    TransactionType::Expense->value,
                    TransactionType::Transfer->value,
                ]
            )
            ->groupBy('account_id')
            ->get();

        $deltas = [];
        foreach ($primaryRows as $row) {
            $accId = (string) $row->getAttribute('account_id');
            $deltas[$accId] = (int) $row->getAttribute('delta');
        }

        // 2. Incoming transfer deltas (to_account_id)
        $transferInRows = Transaction::query()
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Transfer)
            ->whereIn('to_account_id', $uncachedIds)
            ->selectRaw('to_account_id, COALESCE(SUM(amount), 0) as transfer_in')
            ->groupBy('to_account_id')
            ->get();

        foreach ($transferInRows as $row) {
            $accId = (string) $row->getAttribute('to_account_id');
            $deltas[$accId] = ($deltas[$accId] ?? 0) + (int) $row->getAttribute('transfer_in');
        }

        foreach ($uncached as $accId => $account) {
            $balance = $account->opening_balance + ($deltas[$accId] ?? 0);
            Cache::put(self::CACHE_PREFIX . $accId, $balance, self::CACHE_TTL_SECONDS);
            $balances[$accId] = $balance;
        }

        return $balances;
    }
}
