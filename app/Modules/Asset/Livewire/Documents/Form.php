<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Documents;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Enums\DocumentType;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Services\DocumentReminderSync;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\PlannedExpenseData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Form extends Component
{
    #[Locked]
    public ?string $documentId = null;

    public ?string $assetId = null;

    public string $type = 'warranty';
    public string $title = '';
    public string $number = '';
    public string $issuer = '';
    public ?string $issued_on = null;
    public ?string $expires_on = null;
    public int $remind_days_lead = 30;
    public ?int $renewal_cost_estimate = null;
    public bool $add_to_finance_plan = false;
    public string $notes = '';

    public function mount(?string $asset = null, ?string $document = null): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        $assetQuery = request()->query('asset');
        $asset = $asset ?? (is_string($assetQuery) && $assetQuery !== '' ? $assetQuery : null);

        if ($document) {
            $existing = AssetDocument::where('household_id', $household?->id)->where('id', $document)->firstOrFail();
            $this->documentId = $existing->id;
            $this->assetId = $existing->asset_id;
            $this->type = $existing->type->value;
            $this->title = $existing->title;
            $this->number = $existing->number ?? '';
            $this->issuer = $existing->issuer ?? '';
            $this->issued_on = $existing->issued_on?->toDateString();
            $this->expires_on = $existing->expires_on?->toDateString();
            $this->remind_days_lead = DocumentReminderSync::leadDays($existing);
            $this->renewal_cost_estimate = $existing->renewal_cost_estimate;
            $this->add_to_finance_plan = $existing->add_to_finance_plan;
            $this->notes = $existing->notes ?? '';
        } elseif ($asset !== null && $asset !== '') {
            $a = Asset::where('household_id', $household?->id)->find($asset);
            if ($a) {
                $this->assetId = $a->id;
                $this->title = 'Dokumen ' . $a->name;
            }
        }
    }

    public function save(FinanceGateway $financeGateway, DocumentReminderSync $documentReminderSync): mixed
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return null;
        }

        $this->assetId = $this->assetId !== '' ? $this->assetId : null;
        $this->issued_on = $this->issued_on !== '' ? $this->issued_on : null;
        $this->expires_on = $this->expires_on !== '' ? $this->expires_on : null;

        $this->validate([
            'title' => 'required|string|max:100',
            'type' => ['required', Rule::enum(DocumentType::class)],
            'assetId' => ['nullable', Rule::exists('ast_assets', 'id')->where('household_id', $household->id)],
            'number' => 'nullable|string|max:80',
            'issuer' => 'nullable|string|max:100',
            'issued_on' => 'nullable|date',
            'expires_on' => 'nullable|date',
            'remind_days_lead' => 'required|integer|min:0|max:365',
            'renewal_cost_estimate' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $user = auth()->user();
        $docType = DocumentType::from($this->type);
        $issuedOn = $this->issued_on ? CarbonImmutable::parse($this->issued_on) : null;
        $expiresOn = $this->expires_on ? CarbonImmutable::parse($this->expires_on) : null;

        $remindDaysArray = array_values(array_unique(array_filter(
            [$this->remind_days_lead, 7, 0],
            fn (int $d): bool => $d <= $this->remind_days_lead && $d >= 0
        )));
        rsort($remindDaysArray);

        $doc = DB::transaction(function () use ($household, $user, $docType, $issuedOn, $expiresOn, $remindDaysArray, $financeGateway, $documentReminderSync): AssetDocument {
            $oldExpiresOn = null;

            if ($this->documentId) {
                $doc = AssetDocument::where('household_id', $household->id)->findOrFail($this->documentId);
                $oldExpiresOn = $doc->expires_on?->toDateString();
                $doc->update([
                    'asset_id' => $this->assetId ?: null,
                    'type' => $docType,
                    'title' => $this->title,
                    'number' => $this->number ?: null,
                    'issuer' => $this->issuer ?: null,
                    'issued_on' => $issuedOn,
                    'expires_on' => $expiresOn,
                    'remind_days' => $remindDaysArray,
                    'renewal_cost_estimate' => $this->renewal_cost_estimate,
                    'add_to_finance_plan' => $this->add_to_finance_plan,
                    'notes' => $this->notes ?: null,
                ]);
            } else {
                $doc = AssetDocument::create([
                    'household_id' => $household->id,
                    'asset_id' => $this->assetId ?: null,
                    'type' => $docType,
                    'title' => $this->title,
                    'number' => $this->number ?: null,
                    'issuer' => $this->issuer ?: null,
                    'issued_on' => $issuedOn,
                    'expires_on' => $expiresOn,
                    'remind_days' => $remindDaysArray,
                    'status' => DocumentStatus::Active,
                    'renewal_cost_estimate' => $this->renewal_cost_estimate,
                    'add_to_finance_plan' => $this->add_to_finance_plan,
                    'notes' => $this->notes ?: null,
                    'created_by' => $user?->id,
                ]);
            }

            // Schedule, update, or cancel real expiry reminder via ReminderService
            $documentReminderSync->sync($household, $doc, $user);

            // BR-AST-031: Planned expense synchronization
            if ($this->add_to_finance_plan && $this->renewal_cost_estimate && $expiresOn) {
                if ($this->documentId !== null && $oldExpiresOn !== null && $oldExpiresOn !== $expiresOn->toDateString()) {
                    try {
                        $financeGateway->cancelPlannedExpenses('asset_document', $doc->id);
                    } catch (\Throwable) {
                    }
                }

                $catId = $financeGateway->defaultCategoryId('asset_maintenance') ?? '';
                if ($catId !== '') {
                    $financeGateway->upsertPlannedExpense(new PlannedExpenseData(
                        name: "Perpanjang: {$doc->title}",
                        categoryId: $catId,
                        accountId: null,
                        amount: (int) $this->renewal_cost_estimate,
                        dueDate: $expiresOn,
                        sourceType: 'asset_document',
                        sourceId: $doc->id,
                    ));
                }
            } elseif ($this->documentId !== null) {
                try {
                    $financeGateway->cancelPlannedExpenses('asset_document', $doc->id);
                } catch (\Throwable) {
                }
            }

            return $doc;
        });

        if ($doc->asset_id) {
            return redirect()->route('assets.show', ['asset' => $doc->asset_id, 'tab' => 'documents']);
        }

        return redirect()->route('assets.documents');
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $assets = Asset::where('household_id', $household?->id)->orderBy('name')->get();

        return view('modules.asset.documents.form', [
            'assets' => $assets,
        ])->layout('layouts.app', ['title' => $this->documentId ? 'Edit Dokumen' : 'Tambah Dokumen']);
    }
}
