<?php

declare(strict_types=1);

namespace App\Modules\Asset\Actions;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Enums\DocumentType;
use App\Modules\Asset\Models\AssetDocument;
use App\Modules\Asset\Services\DocumentReminderSync;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use App\Modules\Finance\DTO\PlannedExpenseData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class RenewDocument
{
    public function __construct(
        private readonly FinanceGateway $financeGateway,
        private readonly ?DocumentReminderSync $documentReminderSync = null,
    ) {
    }

    /**
     * Compute default next expiry date: +5 years for 5-year vehicle registration, +1 year otherwise.
     */
    public static function defaultNextExpiry(AssetDocument $doc, CarbonImmutable $today): CarbonImmutable
    {
        $base = $doc->expires_on ?? $today;

        return $doc->type === DocumentType::VehicleRegistration5y
            ? $base->addYearsNoOverflow(5)
            : $base->addYearNoOverflow();
    }

    /**
     * @param array{
     *     title?: string|null,
     *     number?: string|null,
     *     issuer?: string|null,
     *     issued_on?: CarbonImmutable|string|null,
     *     expires_on?: CarbonImmutable|string|null,
     *     renewal_cost_estimate?: int|null,
     *     add_to_finance_plan?: bool,
     *     cost_paid?: int|null,
     *     account_id?: string|null,
     *     category_id?: string|null,
     *     notes?: string|null,
     * } $data
     */
    public function handle(AssetDocument $oldDoc, array $data, ?User $actor = null): AssetDocument
    {
        return DB::transaction(function () use ($oldDoc, $data, $actor): AssetDocument {
            $reminderSync = $this->documentReminderSync ?? app(DocumentReminderSync::class);

            // 1. Tandai dokumen lama sebagai superseded (BR-AST-050)
            $oldDoc->update([
                'status' => DocumentStatus::Superseded,
            ]);

            // Batalkan pengingat dokumen lama
            $reminderSync->cancel($oldDoc);

            // Batalkan planned item dari dokumen lama jika ada
            if ($oldDoc->add_to_finance_plan) {
                try {
                    $this->financeGateway->cancelPlannedExpenses('asset_document', $oldDoc->id);
                } catch (\Throwable) {
                }
            }

            $household = ($oldDoc->relationLoaded('household') && $oldDoc->household !== null)
                ? $oldDoc->household
                : (app(HouseholdContext::class)->currentOrNull() ?? Household::find($oldDoc->household_id));

            $tz = ($household !== null && $household->timezone !== '') ? $household->timezone : 'Asia/Jakarta';
            $today = CarbonImmutable::parse(CarbonImmutable::now($tz)->toDateString())->startOfDay();

            if (! empty($data['expires_on'])) {
                $expiresOn = is_string($data['expires_on'])
                    ? CarbonImmutable::parse($data['expires_on'])
                    : $data['expires_on'];
            } else {
                $expiresOn = self::defaultNextExpiry($oldDoc, $today);
            }

            $issuedOn = ! empty($data['issued_on'])
                ? (is_string($data['issued_on']) ? CarbonImmutable::parse($data['issued_on']) : $data['issued_on'])
                : $today;

            $addToFinance = (bool) ($data['add_to_finance_plan'] ?? $oldDoc->add_to_finance_plan);
            $renewalEstimate = isset($data['renewal_cost_estimate']) ? (int) $data['renewal_cost_estimate'] : $oldDoc->renewal_cost_estimate;

            // 2. Buat dokumen baru
            $newDoc = AssetDocument::create([
                'household_id' => $oldDoc->household_id,
                'asset_id' => $oldDoc->asset_id,
                'type' => $oldDoc->type,
                'title' => $data['title'] ?? $oldDoc->title,
                'number' => $data['number'] ?? $oldDoc->number,
                'issuer' => $data['issuer'] ?? $oldDoc->issuer,
                'issued_on' => $issuedOn,
                'expires_on' => $expiresOn,
                'remind_days' => $oldDoc->remind_days ?? [30, 7, 0],
                'status' => DocumentStatus::Active,
                'renewal_cost_estimate' => $renewalEstimate,
                'add_to_finance_plan' => $addToFinance,
                'notes' => $data['notes'] ?? $oldDoc->notes,
                'created_by' => $actor?->id,
            ]);

            // Jadwalkan pengingat kedaluwarsa untuk dokumen baru
            if ($household !== null) {
                $reminderSync->sync($household, $newDoc, $actor);
            }

            // 3. Jika biaya perpanjangan dibayarkan sekarang
            $costPaid = (int) ($data['cost_paid'] ?? 0);
            if ($costPaid > 0 && ! empty($data['account_id'])) {
                $catId = $data['category_id']
                    ?? $this->financeGateway->defaultCategoryId('tax')
                    ?? $this->financeGateway->defaultCategoryId('asset_maintenance')
                    ?? '';

                if ($catId !== '') {
                    $this->financeGateway->recordExpense(new ExpenseData(
                        accountId: $data['account_id'],
                        categoryId: $catId,
                        amount: $costPaid,
                        occurredOn: $today,
                        note: 'Perpanjangan dokumen ' . $newDoc->title,
                        sourceType: 'ast_document',
                        sourceId: $newDoc->id,
                    ));
                }
            }

            // 4. Jika masuk ke rencana keuangan untuk perpanjangan berikutnya (BR-AST-031)
            if ($addToFinance && $renewalEstimate && $renewalEstimate > 0) {
                $catId = $data['category_id']
                    ?? $this->financeGateway->defaultCategoryId('asset_maintenance')
                    ?? '';

                if ($catId !== '') {
                    $this->financeGateway->upsertPlannedExpense(new PlannedExpenseData(
                        name: "Perpanjang: {$newDoc->title}",
                        categoryId: $catId,
                        accountId: $data['account_id'] ?? null,
                        amount: $renewalEstimate,
                        dueDate: $expiresOn,
                        sourceType: 'asset_document',
                        sourceId: $newDoc->id,
                    ));
                }
            }

            return $newDoc;
        });
    }
}
