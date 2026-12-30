<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire;

use App\Core\Support\HouseholdContext;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\AllocationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Overview extends Component
{
    public function render(
        HouseholdContext $context,
        AccountBalanceService $balanceService,
        AllocationService $allocationService
    ): View {
        $household = $context->current();
        $resolver = PeriodResolver::for($household);
        $currentPeriod = $resolver->current();

        $balanceSummary = $balanceService->getSummaryForHousehold($household);
        $accounts = $balanceSummary['accounts'];
        $operationalBalance = $balanceSummary['operational'];
        $savingsBalance = $balanceSummary['savings'];
        $totalCombined = $balanceSummary['combined'];

        $latestTransactions = Transaction::query()
            ->where('household_id', $household->id)
            ->with([
                'account' => static fn ($q) => $q->withTrashed(),
                'toAccount' => static fn ($q) => $q->withTrashed(),
                'category' => static fn ($q) => $q->withTrashed(),
                'creator',
            ])
            ->orderByDesc('occurred_on')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $nowLocal = CarbonImmutable::now($tz);
        $today = $nowLocal->toDateString();
        $next7Days = $nowLocal->addDays(7)->toDateString();

        $upcomingObligations = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('direction', Direction::Expense)
            ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
            ->whereBetween('due_date', [$today, $next7Days])
            ->orderBy('due_date')
            ->get();

        $allocationSummary = $allocationService->getAllocationSummary($household, $currentPeriod->key);

        return view('finance::overview', [
            'household' => $household,
            'currentPeriod' => $currentPeriod,
            'accounts' => $accounts,
            'operationalBalance' => $operationalBalance,
            'savingsBalance' => $savingsBalance,
            'totalCombined' => $totalCombined,
            'latestTransactions' => $latestTransactions,
            'upcomingObligations' => $upcomingObligations,
            'allocationSummary' => $allocationSummary,
        ])->layout('layouts.app', ['title' => 'Keuangan Keluarga']);
    }
}
