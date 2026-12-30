<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Actions;

use App\Core\Support\HouseholdContext;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Services\OrganizerReminderSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class UndoCompleteTask
{
    public function __construct(
        private readonly FinanceGateway $financeGateway,
        private readonly OrganizerReminderSyncService $reminderSync,
        private readonly HouseholdContext $context,
    ) {
    }

    public function handle(Task $task): Task
    {
        return DB::transaction(function () use ($task): Task {
            /** @var Task $lockedTask */
            $lockedTask = Task::query()
                ->where('household_id', $task->household_id)
                ->lockForUpdate()
                ->findOrFail($task->id);

            if ($lockedTask->status !== TaskStatus::Done) {
                $task->refresh();

                return $lockedTask;
            }

            // BR-ORG-001 & BR-ORG-003: Never leave two open instances for the same recurring series.
            if ($lockedTask->series_id !== null && $lockedTask->series_id !== '') {
                $hasCompletedSuccessor = ($lockedTask->completed_at !== null || $lockedTask->due_date !== null)
                    && Task::query()
                        ->where('household_id', $lockedTask->household_id)
                        ->where('series_id', $lockedTask->series_id)
                        ->where('id', '!=', $lockedTask->id)
                        ->where('status', TaskStatus::Done)
                        ->where(function (Builder $q) use ($lockedTask): void {
                            if ($lockedTask->completed_at !== null) {
                                $q->where('completed_at', '>', $lockedTask->completed_at);
                            }
                            if ($lockedTask->due_date !== null) {
                                $q->orWhere('due_date', '>', $lockedTask->due_date->toDateString());
                            }
                        })
                        ->exists();

                if ($hasCompletedSuccessor) {
                    // Newer successor was already completed; reopen this historical instance detached
                    // so we do not touch later instances or create duplicate open recurring tasks.
                    $lockedTask->series_id = null;
                    $lockedTask->rrule = null;
                } else {
                    $openSuccessors = Task::query()
                        ->where('household_id', $lockedTask->household_id)
                        ->where('series_id', $lockedTask->series_id)
                        ->where('id', '!=', $lockedTask->id)
                        ->where('status', TaskStatus::Open)
                        ->get();

                    foreach ($openSuccessors as $openSuccessor) {
                        $isUntouched = ! $openSuccessor->items()->where('is_done', true)->exists()
                            && ($openSuccessor->updated_at === null
                                || $openSuccessor->created_at === null
                                || $openSuccessor->updated_at->equalTo($openSuccessor->created_at));

                        if ($isUntouched) {
                            $this->reminderSync->cancelTaskReminders($openSuccessor, $this->context->current());
                            $openSuccessor->forceDelete();
                        } else {
                            // Preserve the modified open successor and detach the reopened task from the series.
                            $lockedTask->series_id = null;
                            $lockedTask->rrule = null;
                        }
                    }
                }
            }

            // If expense transaction was recorded, delete it gracefully (ignore if already deleted)
            if ($lockedTask->expense_transaction_id !== null) {
                try {
                    $this->financeGateway->deleteExpense($lockedTask->expense_transaction_id);
                } catch (ModelNotFoundException) {
                    // Linked Finance transaction was already deleted; clear reference cleanly.
                }

                $lockedTask->expense_transaction_id = null;
            }

            $lockedTask->status = TaskStatus::Open;
            $lockedTask->completed_at = null;
            $lockedTask->completed_by = null;
            $lockedTask->save();

            $this->reminderSync->syncTaskReminder($lockedTask, $this->context->current());

            $task->refresh();

            return $lockedTask;
        });
    }
}
