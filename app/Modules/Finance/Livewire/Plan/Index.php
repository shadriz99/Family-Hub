<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire\Plan;

use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Core\Support\Period;
use App\Core\Support\PeriodResolver;
use App\Modules\Finance\Actions\RecomputePlannedItem;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\PlannedSource;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\AllocationPlan;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\AllocationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Index extends Component
{
    public ?string $periodKey = null;

    // Modals
    public bool $showPayModal = false;
    public bool $showSkipModal = false;
    public bool $showManualModal = false;
    public bool $showAllocationModal = false;

    // Pay Modal Fields
    #[Locked]
    public ?string $payItemId = null;
    public string $payItemName = '';
    public string $payItemDirection = 'expense';
    public string $payAmount = '';
    public ?string $payAccountId = null;
    public string $payDate = '';
    public string $payNote = '';

    // Skip Modal Fields
    #[Locked]
    public ?string $skipItemId = null;
    public string $skipItemDirection = 'expense';
    public string $skipReason = '';

    // Manual Planned Item Fields
    #[Locked]
    public ?string $manualItemId = null;
    public string $manualName = '';
    public string $manualDirection = 'expense';
    public ?string $manualCategoryId = null;
    public ?string $manualAccountId = null;
    public string $manualAmount = '';
    public string $manualDueDate = '';

    // Allocation Plan Form Fields
    public string $allocIncomeBase = '0';
    public string $allocLivingPct = '50';
    public string $allocTertiaryPct = '20';
    public string $allocDebtPct = '10';
    public string $allocSavingsPct = '10';
    public string $allocSocialPct = '10';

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

        $today = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->payDate = $today;
        $this->manualDueDate = $today;
    }

    public function openPay(string $itemId, HouseholdContext $context): void
    {
        $household = $context->current();
        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($itemId);
        $this->payItemId = $item->id;
        $this->payItemName = $item->name;
        $this->payItemDirection = $item->direction->value;
        $this->payAmount = (string) $item->remainingAmount();
        $this->payAccountId = $item->account_id ?? Account::query()->where('household_id', $household->id)->whereNull('archived_at')->first()?->id;
        $this->payDate = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->payNote = '';
        $this->showPayModal = true;
    }

    public function executePayment(
        HouseholdContext $context,
        RecomputePlannedItem $recomputeAction,
        AccountBalanceService $balanceService
    ): void {
        $household = $context->current();

        $this->validate([
            'payAmount' => ['required'],
            'payAccountId' => [
                'required',
                Rule::exists('fin_accounts', 'id')->where('household_id', $household->id),
            ],
            'payDate' => ['required', 'date'],
        ]);

        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->payItemId);
        $parsedAmount = Money::parse($this->payAmount);
        if ($parsedAmount <= 0) {
            $this->addError('payAmount', 'Nominal pembayaran harus lebih besar dari 0.');

            return;
        }
        $date = CarbonImmutable::parse($this->payDate, $household->timezone ?: 'Asia/Jakarta');

        DB::transaction(function () use ($item, $parsedAmount, $date, $recomputeAction, $balanceService): void {
            $type = $item->direction === Direction::Expense ? TransactionType::Expense : TransactionType::Income;

            $tx = new Transaction();
            $tx->household_id = $item->household_id;
            $tx->type = $type;
            $tx->account_id = $this->payAccountId;
            $tx->category_id = $item->category_id;
            $tx->planned_item_id = $item->id;
            $tx->amount = $parsedAmount;
            $tx->occurred_on = $date;
            $tx->note = $this->payNote !== ''
                ? $this->payNote
                : ($item->direction === Direction::Income ? "Penerimaan {$item->name}" : "Pembayaran {$item->name}");
            $tx->allocation = $item->category?->default_allocation;
            $tx->created_by = auth()->id();
            $tx->save();

            $recomputeAction->execute($item);

            $accountId = (string) $this->payAccountId;
            $txId = $tx->id;
            DB::afterCommit(function () use ($balanceService, $accountId, $txId): void {
                $balanceService->bustCache($accountId);
                TransactionRecorded::dispatch($txId);
            });
        });

        $this->showPayModal = false;
        $msg = $item->direction === Direction::Income
            ? "Pemasukan untuk '{$item->name}' berhasil dicatat."
            : "Pembayaran untuk '{$item->name}' berhasil dicatat.";
        session()->flash('message', $msg);
    }

    public function openSkip(string $itemId, HouseholdContext $context): void
    {
        $household = $context->current();
        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($itemId);
        $this->skipItemId = $item->id;
        $this->skipItemDirection = $item->direction->value;
        $this->skipReason = '';
        $this->showSkipModal = true;
    }

    public function executeSkip(HouseholdContext $context): void
    {
        $household = $context->current();
        $this->validate([
            'skipReason' => ['required', 'string', 'min:3', 'max:150'],
        ]);

        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->skipItemId);
        $item->status = PlannedStatus::Skipped;
        $item->status_reason = $this->skipReason;
        $item->save();

        $this->showSkipModal = false;
        session()->flash('message', "Kewajiban '{$item->name}' ditandai dilewati.");
    }

    public function unskipItem(string $itemId, HouseholdContext $context, RecomputePlannedItem $recomputeAction): void
    {
        $household = $context->current();
        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($itemId);
        $item->status = PlannedStatus::Planned;
        $item->status_reason = null;
        $item->save();

        $recomputeAction->execute($item);
        session()->flash('message', "Status kewajiban '{$item->name}' dikembalikan.");
    }

    public function openManualModal(?string $itemId = null): void
    {
        $household = app(HouseholdContext::class)->current();

        if ($itemId !== null) {
            $item = PlannedItem::query()
                ->where('household_id', $household->id)
                ->findOrFail($itemId);
            $this->manualItemId = $item->id;
            $this->manualName = $item->name;
            $this->manualDirection = $item->direction->value;
            $this->manualCategoryId = $item->category_id;
            $this->manualAccountId = $item->account_id;
            $this->manualAmount = (string) $item->amount;
            $this->manualDueDate = $item->due_date->toDateString();
        } else {
            $this->manualItemId = null;
            $this->manualName = '';
            $this->manualDirection = 'expense';
            $this->manualCategoryId = null;
            $this->manualAccountId = null;
            $this->manualAmount = '';
            $this->manualDueDate = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        }
        $this->showManualModal = true;
    }

    public function setManualDirection(string $direction): void
    {
        $next = in_array($direction, ['expense', 'income'], true) ? $direction : 'expense';
        if ($this->manualDirection !== $next) {
            $this->manualDirection = $next;
            $this->manualCategoryId = null;
        }
    }

    public function updatedManualDirection(): void
    {
        $this->manualCategoryId = null;
    }

    public function openEdit(string $itemId): void
    {
        $this->openManualModal($itemId);
    }

    public function saveManualItem(HouseholdContext $context): void
    {
        $household = $context->current();

        $this->validate([
            'manualName' => ['required', 'string', 'max:100'],
            'manualDirection' => ['required', Rule::enum(Direction::class)],
            'manualCategoryId' => [
                'required',
                Rule::exists('fin_categories', 'id')->where('household_id', $household->id),
            ],
            'manualAccountId' => [
                'nullable',
                Rule::exists('fin_accounts', 'id')->where('household_id', $household->id),
            ],
            'manualAmount' => ['required'],
            'manualDueDate' => ['required', 'date'],
        ]);

        $parsedAmount = Money::parse($this->manualAmount);
        if ($parsedAmount <= 0) {
            $this->addError('manualAmount', 'Nominal rencana harus lebih besar dari 0.');

            return;
        }

        $resolver = PeriodResolver::for($household);
        $dueDate = CarbonImmutable::parse($this->manualDueDate, $household->timezone ?: 'Asia/Jakarta');
        $period = $resolver->forDate($dueDate)->key;

        if ($this->manualItemId !== null) {
            $item = PlannedItem::query()
                ->where('household_id', $household->id)
                ->findOrFail($this->manualItemId);
            $item->name = $this->manualName;
            $item->direction = Direction::from($this->manualDirection);
            $item->category_id = $this->manualCategoryId;
            $item->account_id = $this->manualAccountId ?: null;
            $item->amount = $parsedAmount;
            $item->due_date = $dueDate;
            $item->period = $period;
            $item->save();

            $this->showManualModal = false;
            $this->manualItemId = null;
            session()->flash('message', "Rencana '{$item->name}' berhasil diperbarui.");

            return;
        }

        $item = new PlannedItem();
        $item->household_id = $household->id;
        $item->name = $this->manualName;
        $item->direction = Direction::from($this->manualDirection);
        $item->category_id = $this->manualCategoryId;
        $item->account_id = $this->manualAccountId ?: null;
        $item->amount = $parsedAmount;
        $item->due_date = $dueDate;
        $item->period = $period;
        $item->status = PlannedStatus::Planned;
        $item->source_type = PlannedSource::Manual;
        $item->created_by = auth()->id();
        $item->save();

        $this->showManualModal = false;
        $this->manualItemId = null;
        session()->flash('message', "Rencana '{$item->name}' berhasil ditambahkan.");
    }

    public function deleteItem(string $itemId, HouseholdContext $context): void
    {
        $household = $context->current();
        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->findOrFail($itemId);
        $name = $item->name;

        // Unlink any transactions associated with this planned item
        Transaction::query()
            ->where('household_id', $household->id)
            ->where('planned_item_id', $item->id)
            ->update(['planned_item_id' => null]);

        $item->delete();

        session()->flash('message', "Rencana '{$name}' berhasil dihapus.");
    }

    public function openAllocationModal(HouseholdContext $context): void
    {
        $household = $context->current();
        $plan = AllocationPlan::query()
            ->where('household_id', $household->id)
            ->where('period', $this->periodKey)
            ->first();

        if ($plan !== null) {
            $this->allocIncomeBase = (string) $plan->income_base;
            $this->allocLivingPct = (string) ($plan->living_bps / 100);
            $this->allocTertiaryPct = (string) ($plan->tertiary_bps / 100);
            $this->allocDebtPct = (string) ($plan->debt_bps / 100);
            $this->allocSavingsPct = (string) ($plan->savings_bps / 100);
            $this->allocSocialPct = (string) ($plan->social_bps / 100);
        } else {
            $this->allocIncomeBase = '0';
            $this->allocLivingPct = '50';
            $this->allocTertiaryPct = '20';
            $this->allocDebtPct = '10';
            $this->allocSavingsPct = '10';
            $this->allocSocialPct = '10';
        }

        $this->showAllocationModal = true;
    }

    public function saveAllocationPlan(HouseholdContext $context): void
    {
        $this->validate([
            'allocLivingPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'allocTertiaryPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'allocDebtPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'allocSavingsPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'allocSocialPct' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $incomeBase = max(0, Money::parse($this->allocIncomeBase));
        $livingBps = (int) round(((float) $this->allocLivingPct) * 100);
        $tertiaryBps = (int) round(((float) $this->allocTertiaryPct) * 100);
        $debtBps = (int) round(((float) $this->allocDebtPct) * 100);
        $savingsBps = (int) round(((float) $this->allocSavingsPct) * 100);
        $socialBps = (int) round(((float) $this->allocSocialPct) * 100);

        $totalBps = $livingBps + $tertiaryBps + $debtBps + $savingsBps + $socialBps;
        if ($totalBps > 10000) {
            $this->addError('allocLivingPct', 'Total persentase alokasi tidak boleh melebihi 100%.');

            return;
        }

        $household = $context->current();
        $plan = AllocationPlan::query()
            ->where('household_id', $household->id)
            ->where('period', $this->periodKey)
            ->first();

        if ($plan === null) {
            $plan = new AllocationPlan();
            $plan->household_id = $household->id;
            $plan->period = $this->periodKey;
            $plan->created_by = auth()->id();
        }

        $plan->income_base = $incomeBase;
        $plan->living_bps = $livingBps;
        $plan->tertiary_bps = $tertiaryBps;
        $plan->debt_bps = $debtBps;
        $plan->savings_bps = $savingsBps;
        $plan->social_bps = $socialBps;
        $plan->save();

        $this->showAllocationModal = false;
        session()->flash('message', 'Konfigurasi alokasi dana berhasil disimpan.');
    }

    public function render(HouseholdContext $context, AllocationService $allocationService): View
    {
        $household = $context->current();
        $resolver = PeriodResolver::for($household);

        /** @var Period $period */
        $period = $resolver->fromKey($this->periodKey ?? $resolver->current()->key);
        $prevPeriod = $resolver->previous($period);
        $nextPeriod = $resolver->next($period);

        // Fetch all PlannedItems in this period
        $allItems = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('period', $period->key)
            ->with([
                'category' => static fn ($q) => $q->withTrashed()->with(['parent' => static fn ($pq) => $pq->withTrashed()]),
                'account' => static fn ($q) => $q->withTrashed(),
            ])
            ->orderBy('due_date')
            ->get();

        // Income planned items
        $incomeItems = $allItems->where('direction', Direction::Income);
        $planIncomeTotal = $incomeItems->sum('amount');

        // Expense planned items (Fixed obligations)
        $expenseItems = $allItems->where('direction', Direction::Expense);
        $obligationsTotal = $expenseItems->sum('amount');

        // Group expense items (US-FIN-07 AC3): Overdue -> Unpaid -> Partial -> Paid -> Skipped
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $overdueItems = $expenseItems->filter(fn (PlannedItem $i) => $i->isOverdue($tz));
        $unpaidItems = $expenseItems->filter(fn (PlannedItem $i) => $i->status === PlannedStatus::Planned && ! $i->isOverdue($tz));
        $partialItems = $expenseItems->filter(fn (PlannedItem $i) => $i->status === PlannedStatus::Partial && ! $i->isOverdue($tz));
        $paidItems = $expenseItems->filter(fn (PlannedItem $i) => $i->status === PlannedStatus::Paid || $i->paid_before_tracking);
        $skippedItems = $expenseItems->filter(fn (PlannedItem $i) => $i->status === PlannedStatus::Skipped || $i->status === PlannedStatus::Cancelled);

        $unpaidObligationsCount = $overdueItems->count() + $unpaidItems->count() + $partialItems->count();
        $unpaidObligationsAmount = $overdueItems->sum(fn ($i) => $i->remainingAmount())
            + $unpaidItems->sum(fn ($i) => $i->remainingAmount())
            + $partialItems->sum(fn ($i) => $i->remainingAmount());

        // Variable budgets in period
        $variableBudgetTotal = (int) Budget::query()
            ->where('household_id', $household->id)
            ->where('period', $period->key)
            ->sum('amount');

        // Summary Calculations (US-FIN-07 AC2):
        // Rencana Keluar = Kewajiban Tetap + Anggaran Variabel
        $planExpenseTotal = $obligationsTotal + $variableBudgetTotal;
        $remainingPlan = $planIncomeTotal - $planExpenseTotal;

        // Actual Realizations
        $startDate = $period->start->toDateString();
        $endDate = $period->end->toDateString();

        $realizedIncome = (int) Transaction::query()
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Income)
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->sum('amount');

        $realizedExpense = (int) Transaction::query()
            ->where('household_id', $household->id)
            ->where('type', TransactionType::Expense)
            ->whereBetween('occurred_on', [$startDate, $endDate])
            ->sum('amount');

        // Allocation Summary (US-FIN-04A)
        $allocationSummary = $allocationService->getAllocationSummary($household, $period->key);

        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $categories = Category::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->with('parent')
            ->orderBy('sort_order')
            ->get();

        $manualCategoryType = $this->manualDirection === 'income'
            ? CategoryType::Income
            : CategoryType::Expense;

        $manualCategories = $categories
            ->filter(static fn (Category $cat): bool => $cat->type === $manualCategoryType)
            ->values();

        return view('finance::plan.index', [
            'period' => $period,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'planIncomeTotal' => $planIncomeTotal,
            'obligationsTotal' => $obligationsTotal,
            'variableBudgetTotal' => $variableBudgetTotal,
            'planExpenseTotal' => $planExpenseTotal,
            'remainingPlan' => $remainingPlan,
            'realizedIncome' => $realizedIncome,
            'realizedExpense' => $realizedExpense,
            'unpaidObligationsCount' => $unpaidObligationsCount,
            'unpaidObligationsAmount' => $unpaidObligationsAmount,
            'overdueItems' => $overdueItems,
            'unpaidItems' => $unpaidItems,
            'partialItems' => $partialItems,
            'paidItems' => $paidItems,
            'skippedItems' => $skippedItems,
            'incomeItems' => $incomeItems,
            'expenseItems' => $expenseItems,
            'allocationSummary' => $allocationSummary,
            'accounts' => $accounts,
            'categories' => $categories,
            'manualCategories' => $manualCategories,
        ])->layout('layouts.app', ['title' => 'Rencana Bulanan']);
    }
}
