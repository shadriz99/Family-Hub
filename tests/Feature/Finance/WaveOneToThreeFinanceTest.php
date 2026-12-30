<?php

declare(strict_types=1);

use App\Core\Actions\CreateHousehold;
use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Core\Support\PeriodResolver;
use App\Models\User;
use App\Modules\Finance\Actions\AdjustAccountBalance;
use App\Modules\Finance\Actions\GenerateLoanInstallments;
use App\Modules\Finance\Actions\MergeCategories;
use App\Modules\Finance\Actions\RecordTransaction;
use App\Modules\Finance\Actions\UpdateTransaction;
use App\Modules\Finance\Enums\AccountType;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\LoanDirection;
use App\Modules\Finance\Enums\LoanFrequency;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Livewire\Budgets\Index as BudgetsIndex;
use App\Modules\Finance\Livewire\Loans\Show as LoansShow;
use App\Modules\Finance\Livewire\Transactions\Form as TransactionsForm;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Loan;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Services\AccountBalanceService;
use App\Modules\Finance\Services\BudgetService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('modules.finance', true);

    $this->owner = User::create([
        'name' => 'Owner Fin',
        'email' => 'ownerfin@familyhub.test',
        'password' => 'password123',
    ]);
    $this->household = app(CreateHousehold::class)->handle($this->owner, 'Keluarga Fin', 1, 'Asia/Jakarta');
    $this->household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($this->owner);
    app(HouseholdContext::class)->use($this->household);

    $this->account = Account::create([
        'household_id' => $this->household->id,
        'name' => 'BCA Utama',
        'type' => AccountType::Bank,
        'opening_balance' => 10_000_000,
        'opening_date' => now('Asia/Jakarta')->subMonth()->toDateString(),
    ]);

    $this->catA = Category::create([
        'household_id' => $this->household->id,
        'name' => 'Kustom Belanja',
        'type' => CategoryType::Expense,
        'default_allocation' => AllocationCategory::Living,
    ]);

    $this->catB = Category::create([
        'household_id' => $this->household->id,
        'name' => 'Kustom Hiburan',
        'type' => CategoryType::Expense,
        'default_allocation' => AllocationCategory::Tertiary,
    ]);
});

it('includes custom categories (with null system_key) in budget summary and budgets index', function (): void {
    $periodKey = PeriodResolver::for($this->household)->current()->key;
    $summary = app(BudgetService::class)->getBudgetSummary($this->household, $periodKey);
    $names = $summary->map(fn (array $row) => $row['category']->name)->all();

    expect($names)->toContain('Kustom Belanja')
        ->and($names)->toContain('Kustom Hiburan');

    Livewire::test(BudgetsIndex::class)
        ->assertOk()
        ->assertSee('Kustom Belanja');
});

it('does not double-count paid_before_tracking installments on loan progress', function (): void {
    $loan = Loan::create([
        'household_id' => $this->household->id,
        'direction' => LoanDirection::Payable,
        'name' => 'Kredit Motor',
        'counterparty' => 'Leasing ABC',
        'principal' => 10_000_000,
        'installment_count' => 10,
        'installment_amount' => 1_000_000,
        'total_payable' => 10_000_000,
        'frequency' => LoanFrequency::Monthly,
        'first_due_date' => now('Asia/Jakarta')->subMonths(2)->toDateString(),
        'account_id' => $this->account->id,
        'category_id' => $this->catA->id,
        'created_by' => $this->owner->id,
    ]);

    app(GenerateLoanInstallments::class)->execute($loan, 3);

    $component = Livewire::test(LoansShow::class, ['id' => $loan->id])
        ->assertOk();

    // 3 of 10 installments paid before tracking = Rp 3.000.000 paid, Rp 7.000.000 remaining (NOT 6jt paid / 4jt remaining!)
    expect($component->html())->toContain('Rp 3.000.000')
        ->and($component->html())->toContain('Rp 7.000.000');
});

it('edits an existing transaction via finance.transactions.edit and updates splits and account balance', function (): void {
    $tx = app(RecordTransaction::class)->execute($this->household, [
        'type' => TransactionType::Expense,
        'account_id' => $this->account->id,
        'category_id' => $this->catA->id,
        'amount' => 250_000,
        'occurred_on' => now('Asia/Jakarta')->toDateString(),
        'note' => 'Belanja awal',
        'allocation' => AllocationCategory::Living,
    ], $this->owner);

    $this->get(route('finance.transactions.edit', $tx->id))
        ->assertOk();
    app(HouseholdContext::class)->use($this->household);

    Livewire::test(TransactionsForm::class, ['id' => $tx->id])
        ->assertSet('transactionId', $tx->id)
        ->set('amount', '300000')
        ->set('note', 'Belanja diperbarui')
        ->set('is_split', true)
        ->set('splits', [
            ['category_id' => $this->catA->id, 'amount' => '200000', 'notes' => 'Pokok'],
            ['category_id' => $this->catB->id, 'amount' => '100000', 'notes' => 'Jajan'],
        ])
        ->call('saveTransaction')
        ->assertHasNoErrors();

    $tx->refresh();
    expect($tx->amount)->toBe(300_000)
        ->and($tx->note)->toBe('Belanja diperbarui')
        ->and($tx->splits()->count())->toBe(2);

    $balance = app(AccountBalanceService::class)->getBalance($this->account);
    expect($balance)->toBe(9_700_000);
});

it('reassigns transaction splits when merging categories and neutralizes CSV formula injection', function (): void {
    $tx = app(RecordTransaction::class)->execute($this->household, [
        'type' => TransactionType::Expense,
        'account_id' => $this->account->id,
        'category_id' => $this->catA->id,
        'amount' => 100_000,
        'occurred_on' => now('Asia/Jakarta')->toDateString(),
        'payee' => '=CMD|calc',
        'note' => '+SUM(A1:A2)',
        'allocation' => AllocationCategory::Living,
        'splits' => [
            ['category_id' => $this->catB->id, 'amount' => 100_000, 'notes' => 'Split B'],
        ],
    ], $this->owner);

    app(MergeCategories::class)->execute($this->catB, $this->catA);

    expect($tx->splits()->firstOrFail()->category_id)->toBe($this->catA->id)
        ->and($this->catB->fresh()->isArchived())->toBeTrue();

    $response = $this->get(route('finance.export.transactions'));
    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain("'=CMD|calc")
        ->and($csv)->toContain("'+SUM(A1:A2)");
});

it('adjusts account balance against historical balance as-of the specified date', function (): void {
    $today = CarbonImmutable::now('Asia/Jakarta');
    $twoDaysAgo = $today->subDays(2);

    // Spend 1,000,000 today (AFTER $twoDaysAgo)
    app(RecordTransaction::class)->execute($this->household, [
        'type' => TransactionType::Expense,
        'account_id' => $this->account->id,
        'category_id' => $this->catA->id,
        'amount' => 1_000_000,
        'occurred_on' => $today->toDateString(),
        'note' => 'Today expense',
    ], $this->owner);

    // Two days ago balance was 10,000,000; adjust as-of 2 days ago to 10,500,000 => delta should be +500,000 (not +1,500,000!)
    $adj = app(AdjustAccountBalance::class)->execute($this->account, 10_500_000, $twoDaysAgo);

    expect($adj)->not->toBeNull()
        ->and($adj->type)->toBe(TransactionType::Income)
        ->and($adj->amount)->toBe(500_000);

    // Final live balance should be 10,000,000 + 500,000 - 1,000,000 = 9,500,000
    expect(app(AccountBalanceService::class)->getBalance($this->account))->toBe(9_500_000);
});
