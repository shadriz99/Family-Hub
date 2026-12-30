<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Shopping;

use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use App\Modules\Organizer\Enums\ShoppingGroup;
use App\Modules\Organizer\Enums\ShoppingListStatus;
use App\Modules\Organizer\Models\ShoppingItem;
use App\Modules\Organizer\Models\ShoppingList;
use App\Modules\Organizer\Services\ShoppingItemParser;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Show extends Component
{
    #[Locked]
    public string $listId;

    // Quick add
    public string $quickInput = '';
    public ?int $quickEstimatedPrice = null;

    // Inline item edit state
    #[Locked]
    public ?string $editingItemId = null;
    public string $editItemName = '';
    public string $editItemQuantity = '1';
    public ?string $editItemUnit = null;
    public ?int $editItemEstimatedPrice = null;
    public string $editItemGroup = 'other';

    // List rename state
    public bool $showRenameForm = false;
    public string $editListName = '';
    public string $editListStore = '';

    // Complete shopping modal state
    public bool $showCompleteModal = false;
    public int $actualTotal = 0;
    public ?string $expenseAccountId = null;
    public ?string $expenseCategoryId = null;
    public string $uncheckedAction = 'remove'; // remove, move_to_new

    public function mount(string $id): void
    {
        $this->listId = $id;
        // Verify list exists in current household immediately
        $this->getList();

        // Pre-fill account & default shopping category from Finance Gateway
        $gateway = app(FinanceGateway::class);
        $accounts = $gateway->accountOptions();
        if (! empty($accounts)) {
            $this->expenseAccountId = array_key_first($accounts);
        }
        $this->expenseCategoryId = $gateway->defaultCategoryId('shopping');
    }

    public function addItem(): void
    {
        if (trim($this->quickInput) === '') {
            return;
        }

        $this->validate([
            'quickInput' => ['required', 'string', 'max:200'],
            'quickEstimatedPrice' => ['nullable', 'integer', 'min:0'],
        ]);

        $list = $this->getList();
        $parsed = app(ShoppingItemParser::class)->parse($this->quickInput);

        $maxSort = (int) $list->items()->max('sort_order');

        $list->items()->create([
            'name' => $parsed['name'],
            'quantity' => $parsed['quantity'],
            'unit' => $parsed['unit'],
            'estimated_price' => $this->quickEstimatedPrice,
            'group' => $parsed['group'],
            'sort_order' => $maxSort + 1,
        ]);

        $this->quickInput = '';
        $this->quickEstimatedPrice = null;
    }

    public function toggleItem(string $itemId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $list = $this->getList();
        /** @var ShoppingItem $item */
        $item = $list->items()->whereKey($itemId)->firstOrFail();

        $item->is_checked = ! $item->is_checked;
        if ($item->is_checked) {
            $item->checked_by = $user->id;
            $item->checked_at = CarbonImmutable::now();
        } else {
            $item->checked_by = null;
            $item->checked_at = null;
        }
        $item->save();
    }

    public function deleteItem(string $itemId): void
    {
        $list = $this->getList();
        /** @var ShoppingItem $item */
        $item = $list->items()->whereKey($itemId)->firstOrFail();
        $item->delete();

        if ($this->editingItemId === $itemId) {
            $this->cancelEditItem();
        }
    }

    public function startEditItem(string $itemId): void
    {
        $list = $this->getList();
        /** @var ShoppingItem $item */
        $item = $list->items()->whereKey($itemId)->firstOrFail();

        $this->editingItemId = $item->id;
        $this->editItemName = $item->name;
        $this->editItemQuantity = (string) ($item->quantity + 0);
        $this->editItemUnit = $item->unit;
        $this->editItemEstimatedPrice = $item->estimated_price;
        $this->editItemGroup = $item->group->value;
    }

    public function cancelEditItem(): void
    {
        $this->editingItemId = null;
        $this->editItemName = '';
        $this->editItemQuantity = '1';
        $this->editItemUnit = null;
        $this->editItemEstimatedPrice = null;
        $this->editItemGroup = ShoppingGroup::Other->value;
        $this->resetErrorBag(['editItemName', 'editItemQuantity', 'editItemUnit', 'editItemEstimatedPrice', 'editItemGroup']);
    }

    public function saveEditItem(): void
    {
        if ($this->editingItemId === null) {
            return;
        }

        $this->editItemUnit = $this->editItemUnit !== null && trim($this->editItemUnit) !== '' ? trim($this->editItemUnit) : null;

        $this->validate([
            'editItemName' => ['required', 'string', 'max:100'],
            'editItemQuantity' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'editItemUnit' => ['nullable', 'string', 'max:20'],
            'editItemEstimatedPrice' => ['nullable', 'integer', 'min:0'],
            'editItemGroup' => ['required', Rule::enum(ShoppingGroup::class)],
        ]);

        $list = $this->getList();
        /** @var ShoppingItem $item */
        $item = $list->items()->whereKey($this->editingItemId)->firstOrFail();

        $item->name = trim($this->editItemName);
        $item->quantity = (float) $this->editItemQuantity;
        $item->unit = $this->editItemUnit;
        $item->estimated_price = $this->editItemEstimatedPrice;
        $item->group = ShoppingGroup::from($this->editItemGroup);
        $item->save();

        $this->cancelEditItem();
    }

    public function openRenameForm(): void
    {
        $list = $this->getList();
        $this->editListName = $list->name;
        $this->editListStore = $list->store ?? '';
        $this->showRenameForm = true;
    }

    public function cancelRenameForm(): void
    {
        $this->showRenameForm = false;
        $this->resetErrorBag(['editListName', 'editListStore']);
    }

    public function saveListDetails(): void
    {
        $this->validate([
            'editListName' => ['required', 'string', 'max:80'],
            'editListStore' => ['nullable', 'string', 'max:80'],
        ]);

        $list = $this->getList();
        $list->name = trim($this->editListName);
        $list->store = trim($this->editListStore) !== '' ? trim($this->editListStore) : null;
        $list->save();

        $this->showRenameForm = false;
    }

    public function archiveList(): void
    {
        $list = $this->getList();
        $list->status = ShoppingListStatus::Archived;
        $list->save();
    }

    public function deleteList(): void
    {
        $list = $this->getList();
        $list->delete();

        $this->redirect(route('organizer.shopping.index'), navigate: true);
    }

    public function openCompleteModal(): void
    {
        $list = $this->getList();
        // Default actual total is the sum of estimated prices of checked items
        $checkedEstimated = (int) $list->items
            ->where('is_checked', true)
            ->whereNotNull('estimated_price')
            ->sum(fn ($i) => ((float) $i->quantity) * ((int) $i->estimated_price));

        $this->actualTotal = $checkedEstimated > 0 ? $checkedEstimated : 0;
        $this->showCompleteModal = true;
    }

    public function completeShopping(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();

        $this->expenseAccountId = $this->expenseAccountId !== '' ? $this->expenseAccountId : null;
        $this->expenseCategoryId = $this->expenseCategoryId !== '' ? $this->expenseCategoryId : null;

        $rules = [
            'actualTotal' => ['required', 'integer', 'min:0'],
            'uncheckedAction' => ['required', 'in:remove,move_to_new'],
        ];

        if (config('modules.finance', false)) {
            $rules['expenseAccountId'] = [
                'nullable',
                'string',
                Rule::exists('fin_accounts', 'id')
                    ->where('household_id', $household->id)
                    ->whereNull('deleted_at'),
            ];
            $rules['expenseCategoryId'] = [
                'nullable',
                'string',
                Rule::exists('fin_categories', 'id')
                    ->where('household_id', $household->id)
                    ->whereNull('deleted_at'),
            ];
        }

        $this->validate($rules);

        DB::transaction(function () use ($user, $household): void {
            $list = $this->getList();
            $tz = $household->timezone ?: 'Asia/Jakarta';

            $transactionId = $list->transaction_id;
            if (
                $transactionId === null
                && config('modules.finance', false)
                && $this->actualTotal > 0
                && $this->expenseAccountId !== null
                && $this->expenseCategoryId !== null
            ) {
                $gateway = app(FinanceGateway::class);
                $expenseData = new ExpenseData(
                    accountId: $this->expenseAccountId,
                    categoryId: $this->expenseCategoryId,
                    amount: $this->actualTotal,
                    occurredOn: CarbonImmutable::now($tz),
                    note: "Belanja: {$list->name}" . ($list->store ? " di {$list->store}" : ''),
                    sourceType: 'org_shopping_list',
                    sourceId: $list->id,
                );
                $transactionId = $gateway->recordExpense($expenseData);
            }

            // Handle unchecked items
            $uncheckedItems = $list->items()->where('is_checked', false)->get();
            if ($this->uncheckedAction === 'move_to_new' && $uncheckedItems->isNotEmpty()) {
                $newList = ShoppingList::create([
                    'household_id' => $household->id,
                    'created_by' => $user->id,
                    'name' => "Sisa Belanja: {$list->name}",
                    'store' => $list->store,
                    'status' => ShoppingListStatus::Active,
                ]);

                foreach ($uncheckedItems as $item) {
                    $item->shopping_list_id = $newList->id;
                    $item->save();
                }
            } elseif ($this->uncheckedAction === 'remove') {
                $list->items()->where('is_checked', false)->delete();
            }

            $list->status = ShoppingListStatus::Completed;
            $list->completed_at = CarbonImmutable::now();
            $list->completed_by = $user->id;
            $list->actual_total = $this->actualTotal;
            $list->transaction_id = $transactionId;
            $list->save();
        });

        $this->showCompleteModal = false;
        $this->redirect('/organizer/shopping', navigate: true);
    }

    public function reopenList(): void
    {
        $list = $this->getList();
        $list->status = ShoppingListStatus::Active;
        $list->save();
    }

    public function shopAgain(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $oldList = $this->getList();

        $newList = ShoppingList::create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'name' => "Belanja: {$oldList->name}",
            'store' => $oldList->store,
            'status' => ShoppingListStatus::Active,
        ]);

        foreach ($oldList->items as $item) {
            ShoppingItem::create([
                'shopping_list_id' => $newList->id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'estimated_price' => $item->estimated_price,
                'group' => $item->group,
                'note' => $item->note,
                'is_checked' => false,
                'sort_order' => $item->sort_order,
            ]);
        }

        $this->redirect("/organizer/shopping/{$newList->id}", navigate: true);
    }

    private function getList(): ShoppingList
    {
        $household = app(HouseholdContext::class)->current();

        return ShoppingList::query()
            ->where('household_id', $household->id)
            ->with(['items.checkedByUser', 'creator', 'completedByUser'])
            ->findOrFail($this->listId);
    }

    public function render(): View
    {
        $list = $this->getList();
        $household = app(HouseholdContext::class)->current();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        // Separate items into unchecked and checked (checked move to bottom)
        $unchecked = $list->items->where('is_checked', false)->sortBy('sort_order');
        $checked = $list->items->where('is_checked', true)->sortByDesc('checked_at');

        // Group unchecked items visually by ShoppingGroup aisle order
        $uncheckedByGroup = [];
        foreach (ShoppingGroup::cases() as $group) {
            $groupItems = $unchecked->filter(
                static fn (ShoppingItem $item): bool => $item->group === $group,
            );

            if ($groupItems->isEmpty()) {
                continue;
            }

            $groupSubtotal = (int) $groupItems
                ->whereNotNull('estimated_price')
                ->sum(static fn (ShoppingItem $item): float => ((float) $item->quantity) * ((int) $item->estimated_price));

            $uncheckedByGroup[] = [
                'group' => $group,
                'items' => $groupItems,
                'subtotal' => $groupSubtotal,
            ];
        }

        // Compute estimated total from already-loaded items collection (avoids duplicate SQL query on wire:poll)
        $estimatedTotal = (int) $list->items
            ->whereNotNull('estimated_price')
            ->sum(fn (ShoppingItem $item): float => ((float) $item->quantity) * ((int) $item->estimated_price));

        // Autocomplete: top 200 past item names (only needed when list is active)
        $popularItems = $list->status === ShoppingListStatus::Active
            ? ShoppingItem::query()
                ->whereHas('shoppingList', fn ($q) => $q->where('household_id', $household->id))
                ->select('name')
                ->distinct()
                ->limit(200)
                ->pluck('name')
            : collect();

        // Only load Finance options when the completion modal is open
        $accounts = [];
        $categories = [];
        if ($this->showCompleteModal && config('modules.finance', false)) {
            $gateway = app(FinanceGateway::class);
            $accounts = $gateway->accountOptions();
            $categories = $gateway->expenseCategoryOptions();
        }

        return view('modules.organizer.shopping.show', [
            'list' => $list,
            'unchecked' => $unchecked,
            'uncheckedByGroup' => $uncheckedByGroup,
            'checked' => $checked,
            'shoppingGroups' => ShoppingGroup::cases(),
            'popularItems' => $popularItems,
            'accounts' => $accounts,
            'categories' => $categories,
            'estimatedTotal' => $estimatedTotal,
            'timezone' => $tz,
        ])->layout('layouts.app', ['title' => $list->name]);
    }
}
