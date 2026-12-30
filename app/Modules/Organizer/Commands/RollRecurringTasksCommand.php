<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Commands;

use App\Core\Models\Household;
use App\Core\Models\HouseholdMember;
use App\Core\Recurrence\Recurrence;
use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Models\TaskItem;
use App\Modules\Organizer\Services\OrganizerReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RollRecurringTasksCommand extends Command
{
    protected $signature = 'organizer:roll-recurring-tasks';

    protected $description = 'Ensures every active recurring task series has exactly one open instance (BR-ORG-001)';

    public function handle(HouseholdContext $context, OrganizerReminderSyncService $reminderSync): int
    {
        if (! config('modules.organizer', false)) {
            $this->info('Organizer module is disabled. Skipping.');

            return Command::SUCCESS;
        }

        $this->info('Checking recurring task series across all households...');

        $distinctSeries = DB::table('org_tasks')
            ->select('household_id', 'series_id')
            ->whereNotNull('series_id')
            ->whereNotNull('rrule')
            ->whereNull('deleted_at')
            ->distinct()
            ->get();

        $rolledCount = 0;

        foreach ($distinctSeries as $row) {
            $household = Household::find($row->household_id);
            if ($household === null) {
                continue;
            }

            $context->runInContext($household, function () use ($household, $row, $reminderSync, &$rolledCount): void {
                $createdTitle = DB::transaction(function () use ($household, $row, $reminderSync): ?string {
                    // Check if an open instance already exists (BR-ORG-001)
                    $hasOpen = Task::query()
                        ->where('household_id', $household->id)
                        ->where('series_id', $row->series_id)
                        ->where('status', TaskStatus::Open)
                        ->exists();

                    if ($hasOpen) {
                        return null;
                    }

                    // Get the most recent task in the series
                    $lastTask = Task::query()
                        ->with('items')
                        ->where('household_id', $household->id)
                        ->where('series_id', $row->series_id)
                        ->orderByDesc('due_date')
                        ->first();

                    if ($lastTask === null || $lastTask->rrule === null || $lastTask->rrule === '') {
                        return null;
                    }

                    $tz = $household->timezone ?: 'Asia/Jakarta';
                    $nowLocal = CarbonImmutable::now($tz);
                    $currentDueDate = $lastTask->due_date ?? $nowLocal->startOfDay();
                    $nextOccurrence = Recurrence::next($lastTask->rrule, $currentDueDate, $nowLocal);

                    if ($nextOccurrence === null) {
                        return null;
                    }

                    // Determine next assignee with deterministic round-robin rotation across all members
                    $nextAssigneeId = $lastTask->assignee_user_id;
                    if ($lastTask->rotate_assignee) {
                        /** @var list<string> $memberIds */
                        $memberIds = HouseholdMember::query()
                            ->where('household_id', $household->id)
                            ->orderBy('user_id')
                            ->pluck('user_id')
                            ->values()
                            ->all();

                        if (count($memberIds) > 1) {
                            $currentIndex = $lastTask->assignee_user_id !== null
                                ? array_search($lastTask->assignee_user_id, $memberIds, true)
                                : false;

                            $nextIndex = $currentIndex === false
                                ? 0
                                : ($currentIndex + 1) % count($memberIds);

                            $nextAssigneeId = $memberIds[$nextIndex];
                        }
                    }

                    // Create the next open instance with all task fields copied
                    $nextTask = new Task();
                    $nextTask->household_id = $household->id;
                    $nextTask->created_by = $lastTask->created_by;
                    $nextTask->series_id = $lastTask->series_id;
                    $nextTask->title = $lastTask->title;
                    $nextTask->description = $lastTask->description;
                    $nextTask->assignee_user_id = $nextAssigneeId;
                    $nextTask->due_date = $nextOccurrence;
                    $nextTask->due_time = $lastTask->due_time;
                    $nextTask->priority = $lastTask->priority;
                    $nextTask->rrule = $lastTask->rrule;
                    $nextTask->rotate_assignee = $lastTask->rotate_assignee;
                    $nextTask->reminder_offset = $lastTask->reminder_offset;
                    $nextTask->status = TaskStatus::Open;
                    $nextTask->expense_on_complete = $lastTask->expense_on_complete;
                    $nextTask->expense_estimate = $lastTask->expense_estimate;
                    $nextTask->expense_category_id = $lastTask->expense_category_id;
                    $nextTask->sort_order = $lastTask->sort_order;
                    $nextTask->save();

                    // Copy checklist items
                    foreach ($lastTask->items as $item) {
                        $newItem = new TaskItem();
                        $newItem->task_id = $nextTask->id;
                        $newItem->text = $item->text;
                        $newItem->is_done = false;
                        $newItem->sort_order = $item->sort_order;
                        $newItem->save();
                    }

                    $reminderSync->syncTaskReminder($nextTask, $household);

                    return $nextTask->title;
                });

                if ($createdTitle !== null) {
                    $this->line("Generated next recurring task '{$createdTitle}' for series {$row->series_id} in {$household->name}");
                    $rolledCount++;
                }
            });
        }

        $this->info("Recurring tasks roll complete: {$rolledCount} new instances created.");

        return Command::SUCCESS;
    }
}
