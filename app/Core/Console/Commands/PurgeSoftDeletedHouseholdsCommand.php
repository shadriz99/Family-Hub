<?php

declare(strict_types=1);

namespace App\Core\Console\Commands;

use App\Core\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class PurgeSoftDeletedHouseholdsCommand extends Command
{
    protected $signature = 'households:purge-deleted {--days=30 : Purge households deleted older than this number of days}';

    protected $description = 'Permanently purge soft-deleted households and their associated data after retention period';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $threshold = CarbonImmutable::now()->subDays($days);

        $households = Household::onlyTrashed()
            ->where('deleted_at', '<=', $threshold)
            ->get();

        if ($households->isEmpty()) {
            $this->info("No soft-deleted households older than {$days} days found.");

            return self::SUCCESS;
        }

        $childTables = [
            'fin_transaction_splits',
            'fin_transactions',
            'fin_planned_items',
            'fin_recurring_bills',
            'fin_loans',
            'fin_budgets',
            'fin_allocation_plans',
            'fin_accounts',
            'fin_categories',
            'fin_telegram_links',
            'org_shopping_items',
            'org_shopping_lists',
            'org_task_items',
            'org_tasks',
            'org_note_items',
            'org_notes',
            'org_event_exceptions',
            'org_events',
            'ast_meter_readings',
            'ast_service_records',
            'ast_maintenance_plans',
            'ast_issues',
            'ast_documents',
            'ast_assets',
            'ast_categories',
            'ast_locations',
            'ast_vendors',
            'reminder_deliveries',
            'reminders',
            'household_invitations',
            'household_finance_period_settings',
            'household_members',
        ];

        $purgedCount = 0;

        foreach ($households as $household) {
            $id = $household->id;

            DB::transaction(function () use ($household, $id, $childTables): void {
                // Delete child rows whose parents are household-scoped
                if (Schema::hasTable('org_task_items') && Schema::hasTable('org_tasks')) {
                    DB::table('org_task_items')->whereIn('task_id', DB::table('org_tasks')->where('household_id', $id)->select('id'))->delete();
                }
                if (Schema::hasTable('org_note_items') && Schema::hasTable('org_notes')) {
                    DB::table('org_note_items')->whereIn('note_id', DB::table('org_notes')->where('household_id', $id)->select('id'))->delete();
                }
                if (Schema::hasTable('org_shopping_items') && Schema::hasTable('org_shopping_lists')) {
                    DB::table('org_shopping_items')->whereIn('shopping_list_id', DB::table('org_shopping_lists')->where('household_id', $id)->select('id'))->delete();
                }
                if (Schema::hasTable('org_event_exceptions') && Schema::hasTable('org_events')) {
                    DB::table('org_event_exceptions')->whereIn('event_id', DB::table('org_events')->where('household_id', $id)->select('id'))->delete();
                }
                if (Schema::hasTable('fin_transaction_splits') && Schema::hasTable('fin_transactions')) {
                    DB::table('fin_transaction_splits')->whereIn('transaction_id', DB::table('fin_transactions')->where('household_id', $id)->select('id'))->delete();
                }

                foreach ($childTables as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'household_id')) {
                        DB::table($table)->where('household_id', $id)->delete();
                    }
                }

                // Clean household activity logs
                if (Schema::hasTable('activity_log')) {
                    DB::table('activity_log')
                        ->where(function ($q) use ($id): void {
                            $q->where(function ($q2) use ($id): void {
                                $q2->where('subject_type', Household::class)->where('subject_id', $id);
                            })->orWhere('properties->household_id', $id);
                        })
                        ->delete();
                }

                // Storage clean up (household dir + exported ZIPs)
                Storage::disk('local')->deleteDirectory("households/{$id}");
                if (Storage::disk('public')->exists("households/{$id}")) {
                    Storage::disk('public')->deleteDirectory("households/{$id}");
                }
                foreach (glob(storage_path("app/private/exports/household_{$id}_*.zip")) ?: [] as $exportZip) {
                    @unlink($exportZip);
                }

                $household->forceDelete();
            });

            Log::info("Purged soft-deleted household [{$id}] and all associated tenant records.");
            $purgedCount++;
        }

        $this->info("Successfully purged {$purgedCount} soft-deleted household(s).");

        return self::SUCCESS;
    }
}
