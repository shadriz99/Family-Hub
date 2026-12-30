<?php

declare(strict_types=1);

namespace App\Modules\Finance\Livewire\Transactions;

use App\Core\Support\HouseholdContext;
use App\Modules\Finance\Actions\DeleteTransaction;
use App\Modules\Finance\Models\Transaction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Show extends Component
{
    #[Locked]
    public string $id;

    public function mount(string $id): void
    {
        $this->id = $id;
    }

    public function deleteTransaction(HouseholdContext $context, DeleteTransaction $deleteAction): void
    {
        $household = $context->current();
        $tx = Transaction::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->id);

        $deleteAction->execute($tx);

        session()->flash('message', 'Transaksi berhasil dihapus.');
        $this->redirect(route('finance.transactions.index'), navigate: true);
    }

    public function render(HouseholdContext $context): View
    {
        $household = $context->current();
        $transaction = Transaction::query()
            ->where('household_id', $household->id)
            ->with([
                'account' => static fn ($q) => $q->withTrashed(),
                'toAccount' => static fn ($q) => $q->withTrashed(),
                'category' => static fn ($q) => $q->withTrashed()->with(['parent' => static fn ($pq) => $pq->withTrashed()]),
                'splits.category' => static fn ($q) => $q->withTrashed()->with(['parent' => static fn ($pq) => $pq->withTrashed()]),
                'plannedItem',
                'creator',
                'relatedTransaction',
            ])
            ->findOrFail($this->id);

        return view('finance::transactions.show', [
            'tx' => $transaction,
        ])->layout('layouts.app', ['title' => 'Detail Transaksi']);
    }
}
