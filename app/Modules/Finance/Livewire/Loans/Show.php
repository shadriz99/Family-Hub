<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire\Loans;

use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Modules\Finance\Actions\AcceleratedLoanSettlement;
use App\Modules\Finance\Actions\RecomputePlannedItem;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\LoanStatus;
use App\Modules\Finance\Enums\PlannedSource;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Events\TransactionRecorded;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Loan;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Show extends Component
{
    #[Locked]
    public string $id;

    // Installment Pay Modal
    public bool $showPayModal = false;
    public ?string $payItemId = null;
    public string $payItemName = '';
    public string $payAmount = '';
    public ?string $payAccountId = null;
    public string $payDate = '';
    public string $payNote = '';

    // Accelerated Settlement Modal
    public bool $showAcceleratedModal = false;
    public string $settlementAmount = '';
    public ?string $settlementAccountId = null;
    public string $settlementDate = '';
    public string $settlementNote = '';

    public function mount(string $id, HouseholdContext $context): void
    {
        $household = $context->current();
        $today = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->id = $id;
        $this->payDate = $today;
        $this->settlementDate = $today;
    }

    public function openPay(string $itemId, HouseholdContext $context): void
    {
        $household = $context->current();
        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $this->id)
            ->findOrFail($itemId);
        $this->payItemId = $item->id;
        $this->payItemName = $item->name;
        $this->payAmount = (string) $item->remainingAmount();
        $this->payAccountId = $item->account_id ?? Account::query()->where('household_id', $item->household_id)->whereNull('archived_at')->first()?->id;
        $this->payDate = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->payNote = '';
        $this->showPayModal = true;
    }

    public function executePayment(
        RecomputePlannedItem $recomputeAction,
        AccountBalanceService $balanceService,
        HouseholdContext $context,
    ): void {
        $household = $context->current();

        $this->validate([
            'payAmount' => ['required'],
            'payAccountId' => ['required', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'payDate' => ['required', 'date'],
        ]);

        $item = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $this->id)
            ->findOrFail($this->payItemId);
        $parsedAmount = Money::parse($this->payAmount);
        if ($parsedAmount <= 0) {
            $this->addError('payAmount', 'Nominal pembayaran harus lebih dari Rp 0.');

            return;
        }
        $date = CarbonImmutable::parse($this->payDate, $household->timezone ?: 'Asia/Jakarta');

        DB::transaction(function () use ($item, $parsedAmount, $date, $recomputeAction, $balanceService): void {
            $type = $item->direction === Direction::Expense ? TransactionType::Expense : TransactionType::Income;
            $accountId = (string) $this->payAccountId;

            $tx = new Transaction();
            $tx->household_id = $item->household_id;
            $tx->type = $type;
            $tx->account_id = $accountId;
            $tx->category_id = $item->category_id;
            $tx->planned_item_id = $item->id;
            $tx->allocation = $type === TransactionType::Expense ? AllocationCategory::Debt : null;
            $tx->amount = $parsedAmount;
            $tx->occurred_on = $date;
            $tx->note = $this->payNote !== '' ? $this->payNote : "Pembayaran {$item->name}";
            $tx->created_by = auth()->id();
            $tx->save();

            $recomputeAction->execute($item);

            DB::afterCommit(function () use ($balanceService, $accountId, $tx): void {
                $balanceService->bustCache($accountId);
                TransactionRecorded::dispatch($tx->id);
            });
        });

        $this->showPayModal = false;
        session()->flash('message', "Pembayaran untuk '{$item->name}' berhasil dicatat.");
    }

    public function openAcceleratedModal(HouseholdContext $context): void
    {
        $household = $context->current();
        $loan = Loan::query()->where('household_id', $household->id)->findOrFail($this->id);

        $installments = PlannedItem::query()
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $loan->id)
            ->get();

        $paidAmount = (int) $installments->sum(
            fn (PlannedItem $i): int => $i->paid_before_tracking
                ? max((int) $i->paid_amount, (int) $i->amount)
                : (int) $i->paid_amount
        );

        $remaining = max(0, $loan->total_payable - $paidAmount);

        $this->settlementAmount = (string) $remaining;
        $this->settlementAccountId = $loan->account_id;
        $this->settlementDate = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->settlementNote = '';
        $this->showAcceleratedModal = true;
    }

    public function executeAcceleratedSettlement(
        AcceleratedLoanSettlement $action,
        HouseholdContext $context
    ): void {
        $household = $context->current();
        $loan = Loan::query()->where('household_id', $household->id)->findOrFail($this->id);

        $this->validate([
            'settlementAmount' => ['required'],
            'settlementAccountId' => ['required', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'settlementDate' => ['required', 'date'],
        ]);

        $account = Account::query()->where('household_id', $household->id)->findOrFail($this->settlementAccountId);
        $amount = Money::parse($this->settlementAmount);
        $date = CarbonImmutable::parse($this->settlementDate, $household->timezone ?: 'Asia/Jakarta');

        $action->execute(
            $loan,
            $amount,
            $account,
            $date,
            $this->settlementNote !== '' ? $this->settlementNote : null,
            auth()->user()
        );

        $this->showAcceleratedModal = false;
        session()->flash('message', "Pelunasan dipercepat untuk '{$loan->name}' berhasil diproses.");
    }

    public function deleteLoan(HouseholdContext $context): void
    {
        $household = $context->current();
        $loan = Loan::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->id);

        $installmentIds = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $loan->id)
            ->pluck('id');

        $hasInstallmentTransactions = $installmentIds->isNotEmpty() && Transaction::query()
            ->where('household_id', $household->id)
            ->whereIn('planned_item_id', $installmentIds)
            ->exists();

        $hasDisbursementTx = $loan->disbursement_transaction_id !== null && Transaction::query()
            ->where('household_id', $household->id)
            ->where('id', $loan->disbursement_transaction_id)
            ->exists();

        $hasNonPreTrackingPaid = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $loan->id)
            ->where('paid_before_tracking', false)
            ->where('paid_amount', '>', 0)
            ->exists();

        if ($hasInstallmentTransactions || $hasDisbursementTx || $hasNonPreTrackingPaid) {
            session()->flash('error', 'Pinjaman tidak dapat dihapus karena sudah memiliki transaksi tercatat. Hapus transaksi terkait terlebih dahulu atau gunakan Pelunasan Dipercepat.');

            return;
        }

        $loanName = $loan->name;

        DB::transaction(static function () use ($household, $loan): void {
            PlannedItem::query()
                ->where('household_id', $household->id)
                ->where('source_type', PlannedSource::Loan)
                ->where('source_id', $loan->id)
                ->delete();

            $loan->delete();
        });

        session()->flash('message', "Pinjaman '{$loanName}' berhasil dihapus.");
        $this->redirect(route('finance.loans.index'), navigate: true);
    }

    public function render(HouseholdContext $context): View
    {
        $household = $context->current();
        $loan = Loan::query()
            ->where('household_id', $household->id)
            ->with([
                'account' => static fn ($q) => $q->withTrashed(),
                'category' => static fn ($q) => $q->withTrashed(),
            ])
            ->findOrFail($this->id);

        $installments = PlannedItem::query()
            ->where('household_id', $household->id)
            ->where('source_type', PlannedSource::Loan)
            ->where('source_id', $loan->id)
            ->with(['transactions' => static fn ($q) => $q->orderBy('occurred_on')])
            ->orderBy('sequence')
            ->get();

        $hasRecordedPayments = $installments->contains(static fn (PlannedItem $i): bool => $i->transactions->isNotEmpty() || (! $i->paid_before_tracking && $i->paid_amount > 0))
            || ($loan->disbursement_transaction_id !== null && Transaction::query()->where('household_id', $household->id)->where('id', $loan->disbursement_transaction_id)->exists());

        $totalCount = $loan->installment_count;
        $paidCount = $installments->filter(fn (PlannedItem $i) => $i->status === PlannedStatus::Paid || $i->paid_before_tracking)->count();

        $paidAmount = (int) $installments->sum(
            fn (PlannedItem $i): int => $i->paid_before_tracking
                ? max((int) $i->paid_amount, (int) $i->amount)
                : (int) $i->paid_amount
        );

        $remainingAmount = max(0, $loan->total_payable - $paidAmount);

        $lastInstallment = $installments->last();
        $estimatedSettlementDate = $loan->status === LoanStatus::PaidOff
            ? $loan->paid_off_at
            : $lastInstallment?->due_date;

        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        return view('finance::loans.show', [
            'loan' => $loan,
            'installments' => $installments,
            'totalCount' => $totalCount,
            'paidCount' => $paidCount,
            'paidAmount' => $paidAmount,
            'remainingAmount' => $remainingAmount,
            'estimatedSettlementDate' => $estimatedSettlementDate,
            'hasRecordedPayments' => $hasRecordedPayments,
            'accounts' => $accounts,
        ])->layout('layouts.app', ['title' => "Detail Pinjaman: {$loan->name}"]);
    }
}
