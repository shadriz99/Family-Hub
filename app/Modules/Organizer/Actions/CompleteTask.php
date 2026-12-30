<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Actions;

use App\Core\Models\HouseholdMember;
use App\Core\Recurrence\Recurrence;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Finance\DTO\ExpenseData;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Models\TaskItem;
use App\Modules\Organizer\Services\OrganizerReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CompleteTask
{
    public function __construct(
        private readonly HouseholdContext $context,
        private readonly FinanceGateway $financeGateway,
        private readonly OrganizerReminderSyncService $reminderSync,
    ) {
    }

    public function handle(Task $task, User $user, ?ExpenseData $expenseData = null): Task
    {
        return DB::transaction(function () use ($task, $user, $expenseData): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()
                ->with('items')
                ->where('household_id', $task->household_id)
                ->lockForUpdate()
                ->findOrFail($task->id);

            // Guard against double-completion
            if ($lockedTask->status === TaskStatus::Done) {
                $task->refresh();

                return $lockedTask;
            }

            $lockedTask->status = TaskStatus::Done;
            $lockedTask->completed_at = CarbonImmutable::now();
            $lockedTask->completed_by = $user->id;

            // If expense data is provided and no expense has been recorded yet
            if ($expenseData !== null && $lockedTask->expense_transaction_id === null) {
                $transactionId = $this->financeGateway->recordExpense($expenseData);
                $lockedTask->expense_transaction_id = $transactionId;
            }

            $lockedTask->save();

            $household = $this->context->current();
            $this->reminderSync->cancelTaskReminders($lockedTask, $household);

            // Handle recurring task instance generation (BR-ORG-001, BR-ORG-002, BR-ORG-004)
            if ($lockedTask->rrule !== null && $lockedTask->rrule !== '' && $lockedTask->series_id !== null && $lockedTask->series_id !== '') {
                $nextTask = $this->generateNextRecurringInstance($lockedTask);
                if ($nextTask !== null) {
                    $this->reminderSync->syncTaskReminder($nextTask, $household, $user);
                }
            }

            $task->refresh();

            return $lockedTask;
        });
    }

    private function generateNextRecurringInstance(Task $task): ?Task
    {
        if ($task->rrule === null || $task->rrule === '' || $task->series_id === null || $task->series_id === '') {
            return null;
        }

        // BR-ORG-001: Only one open instance per series_id
        $hasOpen = Task::query()
            ->where('household_id', $task->household_id)
            ->where('series_id', $task->series_id)
            ->where('status', TaskStatus::Open)
            ->exists();

        if ($hasOpen) {
            return null;
        }

        $tz = $this->context->current()->timezone ?: 'Asia/Jakarta';
        $currentDueDate = $task->due_date ?? CarbonImmutable::now($tz)->startOfDay();
        $nextOccurrence = Recurrence::next($task->rrule, $currentDueDate, $currentDueDate);

        if ($nextOccurrence === null) {
            // Series ended
            return null;
        }

        // BR-ORG-004: Deterministic round-robin assignee rotation across all household members
        $nextAssigneeId = $task->assignee_user_id;
        if ($task->rotate_assignee) {
            $household = $this->context->current();
            /** @var list<string> $memberIds */
            $memberIds = HouseholdMember::query()
                ->where('household_id', $household->id)
                ->orderBy('user_id')
                ->pluck('user_id')
                ->values()
                ->all();

            if (count($memberIds) > 1) {
                $currentIndex = $task->assignee_user_id !== null
                    ? array_search($task->assignee_user_id, $memberIds, true)
                    : false;

                $nextIndex = $currentIndex === false
                    ? 0
                    : ($currentIndex + 1) % count($memberIds);

                $nextAssigneeId = $memberIds[$nextIndex];
            }
        }

        $nextTask = new Task();
        $nextTask->household_id = $task->household_id;
        $nextTask->created_by = $task->created_by;
        $nextTask->series_id = $task->series_id;
        $nextTask->title = $task->title;
        $nextTask->description = $task->description;
        $nextTask->assignee_user_id = $nextAssigneeId;
        $nextTask->due_date = $nextOccurrence;
        $nextTask->due_time = $task->due_time;
        $nextTask->priority = $task->priority;
        $nextTask->rrule = $task->rrule;
        $nextTask->rotate_assignee = $task->rotate_assignee;
        $nextTask->reminder_offset = $task->reminder_offset;
        $nextTask->status = TaskStatus::Open;
        $nextTask->expense_on_complete = $task->expense_on_complete;
        $nextTask->expense_estimate = $task->expense_estimate;
        $nextTask->expense_category_id = $task->expense_category_id;
        $nextTask->sort_order = $task->sort_order;
        $nextTask->save();

        // Reset and clone checklist items
        foreach ($task->items as $item) {
            $nextItem = new TaskItem();
            $nextItem->task_id = $nextTask->id;
            $nextItem->text = $item->text;
            $nextItem->is_done = false;
            $nextItem->sort_order = $item->sort_order;
            $nextItem->save();
        }

        return $nextTask;
    }
}
