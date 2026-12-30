<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Services;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Actions\RecordService;
use App\Modules\Asset\Actions\UpdateServiceRecord;
use App\Modules\Asset\Enums\ServiceType;
use App\Modules\Asset\Models\Asset;
use App\Modules\Asset\Models\Issue;
use App\Modules\Asset\Models\MaintenancePlan;
use App\Modules\Asset\Models\ServiceRecord;
use App\Modules\Asset\Models\Vendor;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\Enums\Direction;
use App\Modules\Finance\Enums\PlannedStatus;
use App\Modules\Finance\Models\PlannedItem;
use App\Modules\Finance\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
final class Form extends Component
{
    #[Locked]
    public ?string $serviceId = null;

    #[Locked]
    public string $assetId = '';

    #[Locked]
    public ?string $planId = null;

    #[Locked]
    public ?string $issueId = null;

    public string $type = 'preventive';
    public string $performed_on = '';
    public ?int $meter_reading = null;
    public ?string $vendor_id = null;
    public ?int $cost = 0;
    public string $description = '';
    public string $parts = '';
    public ?string $service_warranty_until = null;

    // Finance options
    public bool $record_expense = true;
    public ?string $account_id = null;
    public ?string $category_id = null;
    public ?string $planned_item_id = null;

    public function mount(?string $asset = null, ?string $service = null, ?string $plan = null, ?string $issue = null): void
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $financeGateway = app(FinanceGateway::class);
        $accountOpts = $financeGateway->accountOptions();
        if (count($accountOpts) > 0) {
            $this->account_id = array_key_first($accountOpts);
        }

        if ($service !== null && $service !== '') {
            $existing = ServiceRecord::where('household_id', $household?->id)->findOrFail($service);
            $this->serviceId = $existing->id;
            $this->assetId = $existing->asset_id;
            $this->planId = $existing->maintenance_plan_id;
            $this->issueId = $existing->issue_id;
            $this->type = $existing->type->value;
            $this->performed_on = $existing->performed_on->toDateString();
            $this->meter_reading = $existing->meter_reading;
            $this->vendor_id = $existing->vendor_id;
            $this->cost = $existing->cost;
            $this->description = $existing->description ?? '';
            $this->parts = $existing->parts ?? '';
            $this->record_expense = $existing->transaction_id !== null;

            if ($existing->transaction_id !== null && config('modules.finance', false) && class_exists(Transaction::class)) {
                $tx = Transaction::where('household_id', $household?->id)->find($existing->transaction_id);
                if ($tx !== null) {
                    $this->account_id = $tx->account_id;
                    $this->category_id = $tx->category_id;
                    $this->planned_item_id = $tx->planned_item_id;
                }
            }

            return;
        }

        $assetRecord = Asset::where('household_id', $household?->id)->findOrFail((string) $asset);
        $this->assetId = $assetRecord->id;
        $this->performed_on = CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString();
        $this->meter_reading = $assetRecord->current_meter;

        $planQuery = request()->query('plan');
        $plan = $plan ?? (is_string($planQuery) && $planQuery !== '' ? $planQuery : null);

        $issueQuery = request()->query('issue');
        $issue = $issue ?? (is_string($issueQuery) && $issueQuery !== '' ? $issueQuery : null);

        if ($plan !== null && $plan !== '') {
            $planRecord = MaintenancePlan::where('household_id', $household?->id)
                ->where('asset_id', $assetRecord->id)
                ->where('id', $plan)
                ->first();
            if ($planRecord) {
                $this->planId = $planRecord->id;
                $this->description = $planRecord->name;
                $this->cost = $planRecord->estimated_cost ?? 0;
                $this->vendor_id = $planRecord->vendor_id;

                // Auto-select matching unpaid Finance planned item for this maintenance plan
                if (config('modules.finance', false) && class_exists(PlannedItem::class) && $household !== null) {
                    $matchingPlanned = PlannedItem::query()
                        ->where('household_id', $household->id)
                        ->where('direction', Direction::Expense)
                        ->where('source_type', 'asset_maintenance')
                        ->where('source_id', $planRecord->id)
                        ->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial])
                        ->orderBy('due_date')
                        ->first();
                    if ($matchingPlanned !== null) {
                        $this->planned_item_id = $matchingPlanned->id;
                    }
                }
            }
        }

        if ($issue !== null && $issue !== '') {
            $issueRecord = Issue::where('household_id', $household?->id)
                ->where('asset_id', $assetRecord->id)
                ->where('id', $issue)
                ->first();
            if ($issueRecord) {
                $this->issueId = $issueRecord->id;
                $this->type = 'repair';
                $this->description = 'Perbaikan: ' . $issueRecord->title;
                $this->vendor_id = $issueRecord->vendor_id;
            }
        }
    }

    public function save(RecordService $recordServiceAction, UpdateServiceRecord $updateServiceRecordAction): mixed
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        if (! $household) {
            return null;
        }

        $this->vendor_id = $this->vendor_id !== '' ? $this->vendor_id : null;
        $this->account_id = $this->account_id !== '' ? $this->account_id : null;
        $this->category_id = $this->category_id !== '' ? $this->category_id : null;
        $this->planned_item_id = $this->planned_item_id !== '' ? $this->planned_item_id : null;
        $this->service_warranty_until = $this->service_warranty_until !== '' ? $this->service_warranty_until : null;

        $rules = [
            'assetId' => ['required', Rule::exists('ast_assets', 'id')->where('household_id', $household->id)],
            'planId' => ['nullable', Rule::exists('ast_maintenance_plans', 'id')->where('household_id', $household->id)->where('asset_id', $this->assetId)],
            'issueId' => ['nullable', Rule::exists('ast_issues', 'id')->where('household_id', $household->id)->where('asset_id', $this->assetId)],
            'type' => ['required', Rule::enum(ServiceType::class)],
            'performed_on' => 'required|date',
            'cost' => 'nullable|integer|min:0',
            'meter_reading' => 'nullable|integer|min:0',
            'vendor_id' => ['nullable', Rule::exists('ast_vendors', 'id')->where('household_id', $household->id)],
            'description' => 'nullable|string|max:255',
            'parts' => 'nullable|string|max:255',
            'service_warranty_until' => 'nullable|date',
            'account_id' => ['nullable', Rule::exists('fin_accounts', 'id')->where('household_id', $household->id)],
            'category_id' => ['nullable', Rule::exists('fin_categories', 'id')->where('household_id', $household->id)],
        ];

        if (config('modules.finance', false)) {
            $rules['planned_item_id'] = ['nullable', Rule::exists('fin_planned_items', 'id')->where('household_id', $household->id)];
        }

        $this->validate($rules);

        $asset = Asset::where('household_id', $household->id)->findOrFail($this->assetId);

        if ($this->serviceId !== null) {
            $existing = ServiceRecord::where('household_id', $household->id)
                ->where('asset_id', $asset->id)
                ->findOrFail($this->serviceId);

            $updateServiceRecordAction->handle(
                record: $existing,
                data: [
                    'type' => ServiceType::from($this->type),
                    'performed_on' => $this->performed_on,
                    'meter_reading' => $this->meter_reading,
                    'vendor_id' => $this->vendor_id ?: null,
                    'cost' => (int) ($this->cost ?? 0),
                    'description' => $this->description ?: null,
                    'parts' => $this->parts ?: null,
                    'record_expense' => $this->record_expense,
                    'account_id' => $this->account_id ?: null,
                    'category_id' => $this->category_id ?: null,
                    'planned_item_id' => $this->planned_item_id ?: null,
                ],
                actor: auth()->user(),
            );

            return redirect()->route('assets.show', ['asset' => $asset->id, 'tab' => 'history']);
        }

        $recordServiceAction->handle(
            asset: $asset,
            data: [
                'asset_id' => $asset->id,
                'maintenance_plan_id' => $this->planId ?: null,
                'issue_id' => $this->issueId ?: null,
                'type' => ServiceType::from($this->type),
                'performed_on' => $this->performed_on,
                'meter_reading' => $this->meter_reading,
                'vendor_id' => $this->vendor_id ?: null,
                'cost' => (int) ($this->cost ?? 0),
                'description' => $this->description ?: null,
                'parts' => $this->parts ?: null,
                'service_warranty_until' => $this->service_warranty_until ?: null,
                'record_expense' => $this->record_expense,
                'account_id' => $this->account_id ?: null,
                'category_id' => $this->category_id ?: null,
                'planned_item_id' => $this->planned_item_id ?: null,
            ],
            actor: auth()->user(),
        );

        return redirect()->route('assets.show', ['asset' => $asset->id, 'tab' => 'history']);
    }

    public function render(FinanceGateway $financeGateway): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();

        $asset = Asset::where('household_id', $household?->id)->findOrFail($this->assetId);
        $vendors = Vendor::where('household_id', $household?->id)->orderBy('name')->get();
        $accountOptions = $financeGateway->accountOptions();
        $categoryOptions = $financeGateway->expenseCategoryOptions();

        /** @var array<string, string> $plannedItemOptions */
        $plannedItemOptions = [];
        if (config('modules.finance', false) && $household !== null && class_exists(PlannedItem::class)) {
            $unpaidItems = PlannedItem::query()
                ->where('household_id', $household->id)
                ->where('direction', Direction::Expense)
                ->where(function ($q): void {
                    $q->whereIn('status', [PlannedStatus::Planned, PlannedStatus::Partial]);
                    if ($this->planned_item_id !== null && $this->planned_item_id !== '') {
                        $q->orWhere('id', $this->planned_item_id);
                    }
                })
                ->orderBy('due_date')
                ->limit(50)
                ->get();

            foreach ($unpaidItems as $item) {
                $remaining = number_format($item->remainingAmount(), 0, ',', '.');
                $due = $item->due_date->translatedFormat('d M Y');
                $plannedItemOptions[$item->id] = "{$item->name} — Rp {$remaining} (jatuh tempo {$due})";
            }
        }

        return view('modules.asset.services.form', [
            'asset' => $asset,
            'vendors' => $vendors,
            'accountOptions' => $accountOptions,
            'categoryOptions' => $categoryOptions,
            'plannedItemOptions' => $plannedItemOptions,
        ])->layout('layouts.app', ['title' => $this->serviceId ? 'Edit Riwayat Servis' : 'Catat Riwayat Servis']);
    }
}
