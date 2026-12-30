<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire\Transactions;

use App\Core\Support\HouseholdContext;
use App\Core\Support\Money;
use App\Modules\Finance\Actions\RecordTransaction;
use App\Modules\Finance\Actions\UpdateTransaction;
use App\Modules\Finance\Enums\AllocationCategory;
use App\Modules\Finance\Enums\CategoryType;
use App\Modules\Finance\Enums\TransactionType;
use App\Modules\Finance\Models\Account;
use App\Modules\Finance\Models\Category;
use App\Modules\Finance\Models\Transaction;
use App\Modules\Finance\Models\TransactionSplit;
use App\Modules\Finance\Services\CategorySuggestionService;
use App\Modules\Finance\Services\ReceiptOcrService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

final class Form extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?string $transactionId = null;

    // Mode: 'quick', 'detail', 'transfer', 'scan'
    public string $mode = 'quick';
    public string $type = 'expense';

    // Transaction form fields
    public string $amount = '';
    public ?string $account_id = null;
    public ?string $to_account_id = null;
    public ?string $category_id = null;
    public ?string $parent_category_id = null;
    public string $subcategory_name = '';
    public string $occurred_on = '';
    public string $payee = '';
    public string $note = '';
    public ?string $allocation = null;
    public ?string $allocation_detail = null;

    // Transfer admin fee
    public string $admin_fee = '';

    // File upload for receipt
    /** @var mixed */
    public $receipt_file = null;
    public ?string $receipt_ocr_summary = null;
    public ?string $receipt_ocr_raw_text = null;

    // Suggestions
    public ?string $suggested_category_name = null;
    public ?string $suggested_category_id = null;

    // Multi-category Transaction Splits (IMP-03)
    public bool $is_split = false;

    /** @var array<int, array{category_id: string|null, amount: string, notes: string}> */
    public array $splits = [];

    public function toggleSplit(): void
    {
        $this->is_split = ! $this->is_split;
        if ($this->is_split) {
            $this->mode = 'detail';
            if (empty($this->splits)) {
                $this->splits = [
                    ['category_id' => $this->category_id ?: $this->parent_category_id, 'amount' => '', 'notes' => ''],
                    ['category_id' => null, 'amount' => '', 'notes' => ''],
                ];
            }
        }
    }

    public function addSplitRow(): void
    {
        $this->splits[] = ['category_id' => null, 'amount' => '', 'notes' => ''];
    }

    public function removeSplitRow(int $index): void
    {
        if (count($this->splits) > 2) {
            unset($this->splits[$index]);
            $this->splits = array_values($this->splits);
        }
    }

    public function clearReceipt(): void
    {
        $this->receipt_file = null;
        $this->receipt_ocr_summary = null;
        $this->receipt_ocr_raw_text = null;
        $this->resetErrorBag('receipt_file');
    }

    public function getSplitTotalProperty(): int
    {
        $total = 0;
        foreach ($this->splits as $split) {
            if (! empty($split['amount'])) {
                try {
                    $total += Money::parse((string) $split['amount']);
                } catch (\Throwable) {
                    // Ignore parsing error while typing
                }
            }
        }

        return $total;
    }

    public function getSplitRemainderProperty(): int
    {
        $parsedTotal = 0;
        if (! empty($this->amount)) {
            try {
                $parsedTotal = Money::parse($this->amount);
            } catch (\Throwable) {
                // Ignore
            }
        }

        return $parsedTotal - $this->getSplitTotalProperty();
    }

    public function updatedType(HouseholdContext $context): void
    {
        if ($this->type === 'transfer') {
            $this->mode = 'transfer';
            $this->is_split = false;

            return;
        }

        if ($this->transactionId !== null) {
            $this->mode = 'detail';
        } elseif ($this->mode === 'transfer') {
            $this->mode = 'quick';
        }

        if ($this->type !== 'expense') {
            $this->is_split = false;
        }

        // Clear parent/category only if currently selected category does not match new type
        $expectedCatType = $this->type === 'income' ? CategoryType::Income : CategoryType::Expense;
        $household = $context->current();
        if ($this->parent_category_id !== null) {
            $cat = Category::query()
                ->where('household_id', $household->id)
                ->find($this->parent_category_id);
            if ($cat === null || $cat->type !== $expectedCatType) {
                $this->parent_category_id = null;
                $this->category_id = null;
                $this->subcategory_name = '';
            }
        }
    }

    public function mount(HouseholdContext $context, CategorySuggestionService $suggester, ?string $id = null): void
    {
        $household = $context->current();
        $this->occurred_on = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();

        if ($id !== null) {
            $tx = Transaction::query()
                ->where('household_id', $household->id)
                ->with([
                    'category' => static fn ($q) => $q->withTrashed(),
                    'splits',
                ])
                ->findOrFail($id);

            $this->transactionId = $tx->id;
            $this->type = $tx->type->value;
            $this->mode = $tx->type === TransactionType::Transfer ? 'transfer' : 'detail';
            $this->amount = (string) $tx->amount;
            $this->account_id = $tx->account_id;
            $this->to_account_id = $tx->to_account_id;
            $this->occurred_on = $tx->occurred_on->toDateString();
            $this->payee = (string) ($tx->payee ?? '');
            $this->note = (string) ($tx->note ?? '');
            $this->allocation = $tx->allocation?->value;
            $this->allocation_detail = $tx->allocation_detail;

            if ($tx->type === TransactionType::Expense && $tx->splits->isNotEmpty()) {
                $this->is_split = true;
                $this->category_id = $tx->category_id;
                $this->splits = $tx->splits
                    ->map(static fn (TransactionSplit $split): array => [
                        'category_id' => $split->category_id,
                        'amount' => (string) $split->amount,
                        'notes' => (string) ($split->notes ?? ''),
                    ])
                    ->values()
                    ->all();
            } elseif ($tx->category !== null) {
                if ($tx->category->parent_id !== null) {
                    $this->parent_category_id = $tx->category->parent_id;
                    $this->subcategory_name = $tx->category->name;
                    $this->category_id = $tx->category->id;
                } else {
                    $this->parent_category_id = $tx->category->id;
                    $this->subcategory_name = '';
                    $this->category_id = $tx->category->id;
                }
            }

            if ($tx->type === TransactionType::Transfer) {
                $feeTx = Transaction::query()
                    ->where('household_id', $household->id)
                    ->where('related_transaction_id', $tx->id)
                    ->first();
                if ($feeTx !== null) {
                    $this->admin_fee = (string) $feeTx->amount;
                }
            }

            return;
        }

        $this->type = request()->query('type', 'expense');
        if ($this->type === 'transfer') {
            $this->mode = 'transfer';
        }

        // Default to last account used by this user in this household
        $lastTx = Transaction::query()
            ->where('household_id', $household->id)
            ->where('created_by', auth()->id())
            ->latest('created_at')
            ->first();

        $defaultAccount = $lastTx !== null ? $lastTx->account : Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->first();

        $this->account_id = $defaultAccount?->id;

        // Pre-fill from Android PWA Share Target OCR result if present
        /** @var array<string, mixed>|null $shared */
        $shared = session()->pull('pwa_shared_receipt');
        if (is_array($shared)) {
            if (! empty($shared['error'])) {
                $this->receipt_ocr_summary = (string) $shared['error'];
            } else {
                if (! empty($shared['payee'])) {
                    $this->payee = (string) $shared['payee'];
                    $typeEnum = TransactionType::tryFrom($this->type) ?? TransactionType::Expense;
                    $suggestion = $suggester->suggestCategory($household, $this->payee, $typeEnum);
                    if ($suggestion !== null) {
                        $this->suggested_category_id = $suggestion->id;
                        $this->suggested_category_name = $suggestion->name;
                    }
                }
                if (! empty($shared['occurred_on'])) {
                    $this->occurred_on = (string) $shared['occurred_on'];
                }
                if (! empty($shared['amount']) && (int) $shared['amount'] > 0) {
                    $this->amount = (string) ((int) $shared['amount']);
                }
                if (! empty($shared['note'])) {
                    $this->note = (string) $shared['note'];
                }
                if (! empty($shared['raw_text'])) {
                    $this->receipt_ocr_raw_text = (string) $shared['raw_text'];
                }

                $confidencePct = round(((float) ($shared['confidence'] ?? 0)) * 100);
                if (! empty($shared['amount'])) {
                    $formattedAmount = 'Rp ' . number_format((int) $shared['amount'], 0, ',', '.');
                    $merchantInfo = ! empty($shared['payee']) ? " ({$shared['payee']})" : '';
                    $this->receipt_ocr_summary = "Struk dari Android Share{$merchantInfo}: Total terbaca {$formattedAmount} (Keyakinan: {$confidencePct}%). Silakan tinjau sebelum menyimpan.";
                } elseif (! empty($shared['payee'])) {
                    $this->receipt_ocr_summary = "Struk dari Android Share: Merchant {$shared['payee']} terdeteksi, silakan masukkan total nominal.";
                }
                $this->mode = 'detail';
            }
        }
    }

    public function updatedPayee(CategorySuggestionService $suggester, HouseholdContext $context): void
    {
        if (trim($this->payee) === '') {
            $this->suggested_category_name = null;
            $this->suggested_category_id = null;

            return;
        }

        $household = $context->current();
        $typeEnum = TransactionType::tryFrom($this->type) ?? TransactionType::Expense;
        $suggestion = $suggester->suggestCategory($household, $this->payee, $typeEnum);

        if ($suggestion !== null) {
            $this->suggested_category_id = $suggestion->id;
            $this->suggested_category_name = $suggestion->name;
        } else {
            $this->suggested_category_id = null;
            $this->suggested_category_name = null;
        }
    }

    public function applySuggestion(): void
    {
        if ($this->suggested_category_id !== null) {
            $cat = Category::find($this->suggested_category_id);
            if ($cat !== null) {
                if ($cat->parent_id !== null) {
                    $this->parent_category_id = $cat->parent_id;
                    $this->subcategory_name = $cat->name;
                    $this->category_id = $cat->id;
                } else {
                    $this->parent_category_id = $cat->id;
                    $this->subcategory_name = '';
                    $this->category_id = $cat->id;
                }
            }
            $this->suggested_category_name = null;
        }
    }

    public function updatedReceiptFile(ReceiptOcrService $ocrService, CategorySuggestionService $suggester, HouseholdContext $context): void
    {
        if (! $this->receipt_file) {
            return;
        }

        try {
            $this->validate([
                'receipt_file' => 'image|max:25600', // 25MB max
            ], [
                'receipt_file.image' => 'File struk harus berupa gambar (JPG, PNG, WebP).',
                'receipt_file.max' => 'Ukuran gambar struk maksimal 25MB.',
            ]);

            $path = $this->receipt_file->getRealPath();
            $result = $ocrService->scan($path);
            $this->receipt_ocr_raw_text = $result['raw_text'] !== null && trim($result['raw_text']) !== ''
                ? trim($result['raw_text'])
                : null;

            if ($result['payee'] !== null) {
                $this->payee = $result['payee'];
                $household = $context->current();
                $typeEnum = TransactionType::tryFrom($this->type) ?? TransactionType::Expense;
                $suggestion = $suggester->suggestCategory($household, $this->payee, $typeEnum);
                if ($suggestion !== null) {
                    $this->suggested_category_id = $suggestion->id;
                    $this->suggested_category_name = $suggestion->name;
                }
            }
            if ($result['occurred_on'] !== null) {
                $this->occurred_on = $result['occurred_on']->toDateString();
            }
            if ($result['amount'] !== null && $result['amount'] > 0) {
                $this->amount = (string) $result['amount'];
            }

            $confidencePct = round($result['confidence'] * 100);
            if ($result['amount'] !== null) {
                $formattedAmount = 'Rp ' . number_format($result['amount'], 0, ',', '.');
                $merchantInfo = $result['payee'] ? " ({$result['payee']})" : '';
                $this->receipt_ocr_summary = "Pindai struk selesai{$merchantInfo}: Total terbaca {$formattedAmount} (Keyakinan: {$confidencePct}%). Silakan tinjau dan konfirmasi sebelum menyimpan.";
            } elseif ($result['payee'] !== null) {
                $this->receipt_ocr_summary = "Pindai struk selesai: Merchant {$result['payee']} terdeteksi, silakan masukkan total nominal.";
            } else {
                $this->receipt_ocr_summary = 'Pindai selesai namun detail nominal/merchant belum terdeteksi. Silakan lengkapi form.';
            }
            $this->mode = 'detail'; // US-FIN-01 AC5: scan always enters review step
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->receipt_ocr_summary = 'Terjadi kesalahan saat memproses OCR struk: ' . $e->getMessage();
        }
    }

    /**
     * Quick save when tapping a category directly (US-FIN-01 AC2).
     */
    public function quickSaveCategory(
        string $categoryId,
        HouseholdContext $context,
        RecordTransaction $recordAction,
        UpdateTransaction $updateAction
    ): void {
        $this->parent_category_id = null;
        $this->subcategory_name = '';
        $this->category_id = $categoryId;

        $parsedAmount = 0;
        try {
            $parsedAmount = Money::parse($this->amount);
        } catch (\Throwable) {
            $this->addError('amount', 'Nominal tidak valid.');

            return;
        }

        if ($parsedAmount <= 0) {
            $this->addError('amount', 'Masukkan nominal sebelum memilih kategori.');

            return;
        }

        $this->saveTransaction($context, $recordAction, $updateAction);
    }

    public function saveTransaction(
        HouseholdContext $context,
        RecordTransaction $recordAction,
        UpdateTransaction $updateAction
    ): void {
        $household = $context->current();
        /** @var list<array{category_id: string, amount: int, notes: string|null}> $normalizedSplits */
        $normalizedSplits = [];

        if ($this->is_split && $this->type === 'expense') {
            if (count($this->splits) < 2) {
                $this->addError('splits', 'Minimal 2 baris rincian kategori untuk split transaksi.');

                return;
            }

            $parsedAmount = 0;
            try {
                $parsedAmount = Money::parse($this->amount);
            } catch (\Throwable) {
                $this->addError('amount', 'Nominal total transaksi tidak valid.');

                return;
            }

            $validSplitCatIds = Category::query()
                ->where('household_id', $household->id)
                ->pluck('id')
                ->all();

            $totalSplit = 0;
            foreach ($this->splits as $idx => $s) {
                if (empty($s['category_id']) || ! in_array($s['category_id'], $validSplitCatIds, true)) {
                    $this->addError("splits.{$idx}.category_id", 'Pilih kategori yang valid.');

                    return;
                }
                if (empty($s['amount'])) {
                    $this->addError("splits.{$idx}.amount", 'Masukkan nominal pecahan.');

                    return;
                }
                try {
                    $val = Money::parse((string) $s['amount']);
                    if ($val <= 0) {
                        $this->addError("splits.{$idx}.amount", 'Nominal pecahan harus lebih dari 0.');

                        return;
                    }
                    $totalSplit += $val;
                    $normalizedSplits[] = [
                        'category_id' => (string) $s['category_id'],
                        'amount' => $val,
                        'notes' => trim((string) $s['notes']) !== '' ? trim((string) $s['notes']) : null,
                    ];
                } catch (\Throwable) {
                    $this->addError("splits.{$idx}.amount", 'Format nominal tidak valid.');

                    return;
                }
            }

            if ($totalSplit !== $parsedAmount) {
                $diff = Money::format(abs($parsedAmount - $totalSplit));
                if ($totalSplit < $parsedAmount) {
                    $this->addError('splits', "Total rincian kurang {$diff} dari total transaksi.");
                } else {
                    $this->addError('splits', "Total rincian melebihi {$diff} dari total transaksi.");
                }

                return;
            }

            $this->category_id = $normalizedSplits[0]['category_id'];
        }

        $rules = [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required'],
            'account_id' => ['required', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'payee' => ['nullable', 'string', 'max:100'],
        ];

        if ($this->type === 'transfer') {
            $rules['to_account_id'] = ['required', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id), 'different:account_id'];
        } elseif ($this->parent_category_id !== null && ! $this->is_split) {
            $rules['parent_category_id'] = ['required', Rule::exists('fin_categories', 'id')->where('household_id', $household->id)];
        } else {
            $rules['category_id'] = ['required', Rule::exists('fin_categories', 'id')->where('household_id', $household->id)];
        }

        $this->validate($rules);

        try {
            $parsedAmount = Money::parse($this->amount);
        } catch (\Throwable) {
            $this->addError('amount', 'Format nominal transaksi tidak valid.');

            return;
        }

        if ($parsedAmount <= 0) {
            $this->addError('amount', 'Nominal transaksi harus lebih dari Rp 0.');

            return;
        }

        $parsedFee = null;
        if ($this->type === 'transfer' && trim($this->admin_fee) !== '') {
            try {
                $feeVal = Money::parse($this->admin_fee);
                if ($feeVal < 0) {
                    $this->addError('admin_fee', 'Biaya admin tidak boleh negatif.');

                    return;
                }
                $parsedFee = $feeVal > 0 ? $feeVal : null;
            } catch (\Throwable) {
                $this->addError('admin_fee', 'Format biaya admin tidak valid.');

                return;
            }
        }

        $occurredOnDate = CarbonImmutable::parse($this->occurred_on, $household->timezone ?: 'Asia/Jakarta');
        $typeEnum = TransactionType::from($this->type);

        // Resolve or auto-create subcategory only AFTER validation passes
        if ($typeEnum !== TransactionType::Transfer && ! $this->is_split && $this->parent_category_id !== null) {
            $parentCat = Category::query()->where('household_id', $household->id)->findOrFail($this->parent_category_id);
            $cleanSub = trim($this->subcategory_name);

            if ($cleanSub !== '') {
                $foundSub = Category::query()
                    ->where('household_id', $household->id)
                    ->where('parent_id', $parentCat->id)
                    ->whereRaw('LOWER(name) = ?', [strtolower($cleanSub)])
                    ->first();

                if ($foundSub === null) {
                    $foundSub = Category::create([
                        'household_id' => $household->id,
                        'parent_id' => $parentCat->id,
                        'name' => $cleanSub,
                        'type' => $parentCat->type,
                        'default_allocation' => $parentCat->default_allocation,
                        'created_by' => auth()->id(),
                    ]);
                }
                $this->category_id = $foundSub->id;
            } else {
                $this->category_id = $parentCat->id;
            }
        }

        $category = null;
        $allocationEnum = null;

        if ($typeEnum === TransactionType::Transfer) {
            $this->category_id = null;
            if ($this->allocation === 'savings' || trim((string) $this->allocation_detail) !== '') {
                $allocationEnum = AllocationCategory::Savings;
            }
        } elseif ($this->category_id !== null) {
            $category = Category::query()->where('household_id', $household->id)->findOrFail($this->category_id);
            if ($typeEnum === TransactionType::Expense) {
                $allocationEnum = $this->allocation !== null
                    ? AllocationCategory::tryFrom($this->allocation)
                    : $category->default_allocation;
            }
        }

        $payload = [
            'type' => $typeEnum,
            'account_id' => (string) $this->account_id,
            'to_account_id' => $typeEnum === TransactionType::Transfer ? $this->to_account_id : null,
            'category_id' => $category?->id,
            'amount' => $parsedAmount,
            'occurred_on' => $occurredOnDate,
            'payee' => $this->payee !== '' ? $this->payee : null,
            'note' => $this->note !== '' ? $this->note : null,
            'allocation' => $allocationEnum,
            'allocation_detail' => $this->allocation_detail !== null && $this->allocation_detail !== ''
                ? $this->allocation_detail
                : null,
            'splits' => $normalizedSplits,
            'admin_fee' => $parsedFee,
        ];

        if ($this->transactionId !== null) {
            $existing = Transaction::query()
                ->where('household_id', $household->id)
                ->findOrFail($this->transactionId);

            $updated = $updateAction->execute($existing, $payload, auth()->user());

            session()->flash('message', 'Transaksi berhasil diperbarui.');
            $this->redirect(route('finance.transactions.show', $updated->id), navigate: true);

            return;
        }

        $tx = $recordAction->execute($household, $payload, auth()->user());

        // US-FIN-01 AC3: Toast with 5-second undo support
        $formatted = Money::format($parsedAmount);
        $catLabel = $category !== null ? $category->name : 'Transfer';
        $message = "{$typeEnum->label()} {$formatted} – {$catLabel} tersimpan";

        session()->flash('undo_id', $tx->id);
        session()->flash('undo_message', $message);

        $this->redirect(route('finance.transactions.index'), navigate: true);
    }

    public function render(HouseholdContext $context): View
    {
        $household = $context->current();

        $accounts = Account::query()
            ->where('household_id', $household->id)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $typeEnum = TransactionType::tryFrom($this->type) ?? TransactionType::Expense;
        $catType = $typeEnum === TransactionType::Income ? CategoryType::Income : CategoryType::Expense;

        // Top 8 most frequent categories in last 30 days for quick add grid
        $thirtyDaysAgo = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->subDays(30)->toDateString();
        $frequentCategoryIds = Transaction::query()
            ->where('household_id', $household->id)
            ->where('type', $typeEnum)
            ->where('occurred_on', '>=', $thirtyDaysAgo)
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->orderByRaw('COUNT(*) DESC')
            ->limit(8)
            ->pluck('category_id')
            ->all();

        $quickCategories = Category::query()
            ->where('household_id', $household->id)
            ->whereIn('id', $frequentCategoryIds)
            ->with('parent')
            ->get();

        // If less than 8, fill with default active categories
        if ($quickCategories->count() < 8) {
            $filler = Category::query()
                ->where('household_id', $household->id)
                ->where('type', $catType)
                ->whereNull('archived_at')
                ->whereNotIn('id', $quickCategories->pluck('id'))
                ->with('parent')
                ->limit(8 - $quickCategories->count())
                ->get();
            $quickCategories = $quickCategories->merge($filler);
        }

        $parentCategories = Category::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->where('type', $catType)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        if ($this->parent_category_id === null && $parentCategories->isNotEmpty()) {
            $this->parent_category_id = $parentCategories->first()->id;
        }

        $availableSubcategories = $this->parent_category_id !== null
            ? Category::query()
                ->where('household_id', $household->id)
                ->where('parent_id', $this->parent_category_id)
                ->whereNull('archived_at')
                ->orderBy('sort_order')
                ->get()
            : collect();

        $allCategories = Category::query()
            ->where('household_id', $household->id)
            ->where('type', $catType)
            ->whereNull('archived_at')
            ->with('parent')
            ->orderBy('sort_order')
            ->get();

        return view('finance::transactions.form', [
            'accounts' => $accounts,
            'quickCategories' => $quickCategories,
            'allCategories' => $allCategories,
            'parentCategories' => $parentCategories,
            'availableSubcategories' => $availableSubcategories,
        ])->layout('layouts.app', ['title' => $this->transactionId !== null ? 'Edit Transaksi' : 'Catat Transaksi']);
    }
}
