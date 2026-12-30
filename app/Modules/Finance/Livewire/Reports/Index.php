<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire\Reports;

use App\Core\Support\HouseholdContext;
use App\Core\Support\Period;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\LoanDirection;
use App\Modules\Finance\Enums\LoanStatus;
use App\Modules\Finance\Enums\PlannedSource;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Loan;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

final class Index extends Component
{
    public ?string $periodKey = null;

    /** @var array<string, mixed> */
    protected $queryString = [
        'periodKey' => ['except' => null, 'as' => 'period'],
    ];

    public function mount(HouseholdContext $context): void
    {
        $household = $context->current();
        $resolver = PeriodResolver::for($household);

        if ($this->periodKey === null) {
            $this->periodKey = $resolver->current()->key;
        }
    }

    public function render(HouseholdContext $context): View
    {
        $household = $context->current();
        $resolver = PeriodResolver::for($household);

        /** @var Period $period */
        $period = $resolver->fromKey($this->periodKey ?? $resolver->current()->key);
        $prevPeriod = $resolver->previous($period);
        $nextPeriod = $resolver->next($period);

        $startDate = $period->start->toDateString();
        $endDate = $period->end->toDateString();

        // 1. Arus kas periode (single conditional aggregate query)
        $cashFlowRow = Transaction::query()
            ->where('household_id', $household->id)
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->whereIn('type', [TransactionType::Income, TransactionType::Expense])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as total_income,
                 COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) as total_expense',
                [TransactionType::Income->value, TransactionType::Expense->value]
            )
            ->first();

        $totalIncome = (int) ($cashFlowRow?->getAttribute('total_income') ?? 0);
        $totalExpense = (int) ($cashFlowRow?->getAttribute('total_expense') ?? 0);
        $netCashFlow = $totalIncome - $totalExpense;

        // 2. Pengeluaran per kategori induk (US-FIN-09 AC2) - grouped aggregates, zero N+1
        $allExpenseCategories = Category::withTrashed()
            ->where('household_id', $household->id)
            ->where('type', CategoryType::Expense)
            ->orderBy('sort_order')
            ->get();

        $parentExpenseCategories = $allExpenseCategories
            ->filter(static fn (Category $c): bool => $c->parent_id === null && ! $c->trashed())
            ->values();

        $catToParent = [];
        foreach ($allExpenseCategories as $cat) {
            $catToParent[$cat->id] = $cat->parent_id ?? $cat->id;
        }

        $spentByParent = [];

        $directCategoryRows = Transaction::query()
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Expense)
            ->whereNotNull('category_id')
            ->whereDoesntHave('splits')
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->groupBy('category_id')
            ->get();

        foreach ($directCategoryRows as $row) {
            $catId = (string) $row->getAttribute('category_id');
            $parentId = $catToParent[$catId] ?? null;
            if ($parentId !== null) {
                $spentByParent[$parentId] = ($spentByParent[$parentId] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        $splitCategoryRows = TransactionSplit::query()
            ->join('fin_transactions', 'fin_transactions.id', '=', 'fin_transaction_splits.transaction_id')
            ->select('fin_transaction_splits.category_id', DB::raw('SUM(fin_transaction_splits.amount) as total'))
            ->where('fin_transactions.household_id', $household->id)
            ->where('fin_transactions.type', TransactionType::Expense->value)
            ->whereNull('fin_transactions.deleted_at')
            ->whereBetween('fin_transactions.occurred_on', [$startDate, $endDate])
            ->groupBy('fin_transaction_splits.category_id')
            ->get();

        foreach ($splitCategoryRows as $row) {
            $catId = (string) $row->getAttribute('category_id');
            $parentId = $catToParent[$catId] ?? null;
            if ($parentId !== null) {
                $spentByParent[$parentId] = ($spentByParent[$parentId] ?? 0) + (int) $row->getAttribute('total');
            }
        }

        $categoryBreakdown = [];
        foreach ($parentExpenseCategories as $parent) {
            $spent = $spentByParent[$parent->id] ?? 0;
            if ($spent > 0) {
                $categoryBreakdown[] = [
                    'category' => $parent,
                    'amount' => $spent,
                    'percentage' => $totalExpense > 0 ? round(($spent / $totalExpense) * 100, 1) : 0.0,
                ];
            }
        }

        usort($categoryBreakdown, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        // 3. Tren 12 periode (US-FIN-09 AC3) - 1 grouped SQL query instead of 24 loop queries
        /** @var list<Period> $orderedPeriods */
        $orderedPeriods = [];
        $cursor = $period;
        for ($i = 0; $i < 12; $i++) {
            $orderedPeriods[] = $cursor;
            $cursor = $resolver->previous($cursor);
        }
        $orderedPeriods = array_reverse($orderedPeriods);

        $trendStart = $orderedPeriods[0]->start->toDateString();
        $trendEnd = $orderedPeriods[count($orderedPeriods) - 1]->end->toDateString();

        $periodBuckets = [];
        foreach ($orderedPeriods as $idx => $p) {
            $periodBuckets[$idx] = [
                'start' => $p->start->toDateString(),
                'end' => $p->end->toDateString(),
                'income' => 0,
                'expense' => 0,
            ];
        }

        $dailyTrendRows = Transaction::query()
            ->select('occurred_on', 'type', DB::raw('SUM(amount) as total'))
            ->where('household_id', $household->id)
            ->whereIn('type', [TransactionType::Income, TransactionType::Expense])
            ->whereBetween('occurred_on', [$trendStart, $trendEnd])
            ->groupBy('occurred_on', 'type')
            ->get();

        foreach ($dailyTrendRows as $row) {
            $dateStr = $row->occurred_on->toDateString();
            $total = (int) $row->getAttribute('total');
            $isIncome = $row->type === TransactionType::Income;

            foreach ($periodBuckets as $idx => $bucket) {
                if ($dateStr >= $bucket['start'] && $dateStr <= $bucket['end']) {
                    if ($isIncome) {
                        $periodBuckets[$idx]['income'] += $total;
                    } else {
                        $periodBuckets[$idx]['expense'] += $total;
                    }
                    break;
                }
            }
        }

        $twelvePeriods = [];
        foreach ($orderedPeriods as $idx => $p) {
            $pInc = $periodBuckets[$idx]['income'];
            $pExp = $periodBuckets[$idx]['expense'];
            $twelvePeriods[] = [
                'period' => $p,
                'label' => $p->start->translatedFormat('M Y'),
                'income' => $pInc,
                'expense' => $pExp,
                'net' => $pInc - $pExp,
            ];
        }

        // 4. Ringkasan pinjaman (US-FIN-09 AC4) - single batch query instead of N+1 per loan
        $activeLoans = Loan::query()
            ->where('household_id', $household->id)
            ->where('status', LoanStatus::Active)
            ->get();

        $totalPayableRemaining = 0;
        $totalReceivableRemaining = 0;

        if ($activeLoans->isNotEmpty()) {
            $loanInstallments = PlannedItem::query()
                ->where('household_id', $household->id)
                ->where('source_type', PlannedSource::Loan)
                ->whereIn('source_id', $activeLoans->pluck('id'))
                ->get(['source_id', 'paid_before_tracking', 'paid_amount', 'amount'])
                ->groupBy('source_id');

            foreach ($activeLoans as $l) {
                $items = $loanInstallments->get($l->id, collect());
                $paid = (int) $items->sum(
                    static fn (PlannedItem $i): int => $i->paid_before_tracking
                        ? max((int) $i->paid_amount, (int) $i->amount)
                        : (int) $i->paid_amount
                );
                $rem = max(0, $l->total_payable - $paid);

                if ($l->direction === LoanDirection::Payable) {
                    $totalPayableRemaining += $rem;
                } else {
                    $totalReceivableRemaining += $rem;
                }
            }
        }

        return view('finance::reports.index', [
            'period' => $period,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netCashFlow' => $netCashFlow,
            'categoryBreakdown' => $categoryBreakdown,
            'twelvePeriods' => $twelvePeriods,
            'totalPayableRemaining' => $totalPayableRemaining,
            'totalReceivableRemaining' => $totalReceivableRemaining,
        ])->layout('layouts.app', ['title' => 'Laporan Keuangan']);
    }
}
