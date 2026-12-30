<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Issues;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\IssueStatus;
use App\Modules\Asset\Models\Issue;
use App\Modules\Asset\Models\Vendor;
use App\Modules\Asset\Services\WhatsAppLinkGenerator;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Show extends Component
{
    #[Locked]
    public string $issueId;

    // Schedule / Reschedule modal
    public bool $showScheduleModal = false;
    public string $scheduledOn = '';
    public ?string $scheduleVendorId = null;

    // Resolve modal (supports both simple resolution & house-level service/expense logging)
    public bool $showResolveModal = false;
    public string $resolutionNote = '';
    public ?string $resolutionVendorId = null;
    public ?int $resolutionCost = null;
    public bool $resolutionRecordExpense = false;
    public ?string $resolutionAccountId = null;
    public ?string $resolutionCategoryId = null;

    public function mount(string $issue, FinanceGateway $financeGateway): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $record = Issue::where('household_id', $household?->id)->findOrFail($issue);
        $this->issueId = $record->id;
        $todayStr = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->scheduledOn = $record->scheduled_on?->toDateString() ?? $todayStr;
        $this->scheduleVendorId = $record->vendor_id;
        $this->resolutionVendorId = $record->vendor_id;

        $accountOpts = $financeGateway->accountOptions();
        if (count($accountOpts) > 0) {
            $this->resolutionAccountId = array_key_first($accountOpts);
        }
    }

    public function openScheduleModal(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $issue = Issue::where('household_id', $household?->id)->findOrFail($this->issueId);
        $todayStr = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->scheduledOn = ($issue->scheduled_on !== null && $issue->scheduled_on->toDateString() >= $todayStr)
            ? $issue->scheduled_on->toDateString()
            : $todayStr;
        $this->scheduleVendorId = $issue->vendor_id;
        $this->resetErrorBag();
        $this->showScheduleModal = true;
    }

    public function saveSchedule(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $issue = Issue::where('household_id', $household->id)->findOrFail($this->issueId);

        $this->scheduleVendorId = $this->scheduleVendorId !== '' ? $this->scheduleVendorId : null;
        $todayStr = CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString();

        $this->validate([
            'scheduledOn' => ['required', 'date', 'after_or_equal:' . $todayStr],
            'scheduleVendorId' => ['nullable', Rule::exists('ast_vendors', 'id')->where('household_id', $household->id)],
        ], [
            'scheduledOn.after_or_equal' => 'Tanggal jadwal teknisi harus hari ini atau yang akan datang.',
        ]);

        $issue->update([
            'status' => IssueStatus::Scheduled,
            'scheduled_on' => CarbonImmutable::parse($this->scheduledOn),
            'vendor_id' => $this->scheduleVendorId ?: null,
        ]);

        $this->showScheduleModal = false;
    }

    public function markInProgress(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $issue = Issue::where('household_id', $household?->id)->findOrFail($this->issueId);

        $issue->update([
            'status' => IssueStatus::InProgress,
        ]);
    }

    public function openResolveModal(bool $withExpense = false): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $issue = Issue::where('household_id', $household?->id)->findOrFail($this->issueId);
        $this->resolutionNote = $withExpense ? '' : 'Diperbaiki sendiri / tanpa biaya servis';
        $this->resolutionVendorId = $issue->vendor_id;
        $this->resolutionCost = $withExpense ? 0 : null;
        $this->resolutionRecordExpense = $withExpense;
        $this->resetErrorBag();
        $this->showResolveModal = true;
    }

    public function saveResolve(FinanceGateway $financeGateway): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return;
        }

        $issue = Issue::where('household_id', $household->id)->findOrFail($this->issueId);

        $this->resolutionVendorId = $this->resolutionVendorId !== '' ? $this->resolutionVendorId : null;
        $this->resolutionAccountId = $this->resolutionAccountId !== '' ? $this->resolutionAccountId : null;
        $this->resolutionCategoryId = $this->resolutionCategoryId !== '' ? $this->resolutionCategoryId : null;

        $this->validate([
            'resolutionNote' => 'nullable|string|max:500',
            'resolutionVendorId' => ['nullable', Rule::exists('ast_vendors', 'id')->where('household_id', $household->id)],
            'resolutionCost' => 'nullable|integer|min:0',
            'resolutionAccountId' => ['nullable', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'resolutionCategoryId' => ['nullable', Rule::exists('fin_categories', 'id')->where('household_id', $household->id)],
        ]);

        $today = CarbonImmutable::parse(
            CarbonImmutable::now($household->timezone ?: 'Asia/Jakarta')->toDateString()
        )->startOfDay();

        DB::transaction(function () use ($issue, $today, $financeGateway): void {
            $cost = (int) ($this->resolutionCost ?? 0);
            $note = trim($this->resolutionNote);
            if ($note === '') {
                $note = $cost > 0
                    ? 'Diselesaikan (biaya Rp ' . number_format($cost, 0, ',', '.') . ')'
                    : 'Selesai';
            }

            $updateData = [
                'status' => IssueStatus::Resolved,
                'resolved_on' => $today,
                'resolution_note' => $note,
            ];

            if ($this->resolutionVendorId !== null) {
                $updateData['vendor_id'] = $this->resolutionVendorId;
            }

            $issue->update($updateData);

            // Support logging repair expense directly for house-level issues (or any issue resolved with cost)
            if ($this->resolutionRecordExpense && $cost > 0 && ! empty($this->resolutionAccountId)) {
                $catId = $this->resolutionCategoryId
                    ?? $financeGateway->defaultCategoryId('asset_maintenance')
                    ?? '';

                if ($catId !== '') {
                    $financeGateway->recordExpense(new ExpenseData(
                        accountId: $this->resolutionAccountId,
                        categoryId: $catId,
                        amount: $cost,
                        occurredOn: $today,
                        note: 'Perbaikan: ' . $issue->title . ($note !== 'Selesai' ? ' — ' . $note : ''),
                        sourceType: 'ast_issue',
                        sourceId: $issue->id,
                    ));
                }
            }
        });

        $this->showResolveModal = false;
    }

    public function markCancelled(): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $issue = Issue::where('household_id', $household?->id)->findOrFail($this->issueId);

        $issue->update([
            'status' => IssueStatus::Cancelled,
        ]);
    }

    public function render(FinanceGateway $financeGateway): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $user = auth()->user();

        $issue = Issue::with(['asset.location', 'location', 'vendor', 'reporter', 'serviceRecords.vendor'])
            ->where('household_id', $household?->id)
            ->findOrFail($this->issueId);

        $vendors = Vendor::where('household_id', $household?->id)->orderBy('name')->get();
        $accountOptions = $financeGateway->accountOptions();
        $categoryOptions = $financeGateway->expenseCategoryOptions();

        $whatsappUrl = null;
        if ($issue->vendor !== null && $user !== null && $household !== null) {
            $whatsappUrl = WhatsAppLinkGenerator::generate($issue->vendor, $user, $household, $issue->asset);
        }

        $financeEnabled = (bool) config('modules.finance', false) && Route::has('finance.transactions.show');
        $issueTransactions = collect();
        if ($financeEnabled && $household !== null && class_exists(Transaction::class)) {
            $issueTransactions = Transaction::query()
                ->where('household_id', $household->id)
                ->where('source_type', 'ast_issue')
                ->where('source_id', $issue->id)
                ->orderByDesc('occurred_on')
                ->get(['id', 'amount', 'occurred_on', 'note']);
        }

        return view('modules.asset.issues.show', [
            'issue' => $issue,
            'vendors' => $vendors,
            'whatsappUrl' => $whatsappUrl,
            'accountOptions' => $accountOptions,
            'categoryOptions' => $categoryOptions,
            'financeEnabled' => $financeEnabled,
            'issueTransactions' => $issueTransactions,
        ])->layout('layouts.app', ['title' => $issue->title]);
    }
}
