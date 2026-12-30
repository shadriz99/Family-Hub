<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Tasks;

use App\Core\Models\HouseholdMember;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Contracts\FinanceGateway;
use App\Modules\Organizer\Actions\CreateTask;
use App\Modules\Organizer\Enums\TaskPriority;
use App\Modules\Organizer\Enums\TaskReminderOffset;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Models\TaskItem;
use App\Modules\Organizer\Services\OrganizerReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Form extends Component
{
    #[Locked]
    public ?string $taskId = null;
    public string $title = '';
    public ?string $description = null;
    public ?string $assignee_user_id = null;
    public ?string $due_date = null;
    public ?string $due_time = null;
    public string $priority = 'normal';
    public ?string $recurrencePreset = 'none'; // none, daily, weekly, monthly, yearly
    public ?string $customRrule = null;
    public bool $rotate_assignee = false;
    public ?string $reminder_offset = null;
    public bool $expense_on_complete = false;
    public ?int $expense_estimate = null;
    public ?string $expense_category_id = null;

    /** @var array<int, array{id?: string, text: string, is_done: bool}> */
    public array $items = [];

    public function mount(?string $id = null): void
    {
        if ($id !== null) {
            $household = app(HouseholdContext::class)->current();
            $task = Task::query()
                ->where('household_id', $household->id)
                ->with('items')
                ->findOrFail($id);

            $this->taskId = $task->id;
            $this->title = $task->title;
            $this->description = $task->description;
            $this->assignee_user_id = $task->assignee_user_id;
            $this->due_date = $task->due_date?->toDateString();
            $this->due_time = $task->due_time ? substr($task->due_time, 0, 5) : null;
            $this->priority = $task->priority->value;
            $this->rotate_assignee = $task->rotate_assignee;
            $this->reminder_offset = $task->reminder_offset?->value;
            $this->expense_on_complete = $task->expense_on_complete;
            $this->expense_estimate = $task->expense_estimate;
            $this->expense_category_id = $task->expense_category_id;

            if ($task->rrule) {
                $this->customRrule = $task->rrule;
                $this->recurrencePreset = match ($task->rrule) {
                    'FREQ=DAILY' => 'daily',
                    'FREQ=WEEKLY' => 'weekly',
                    'FREQ=MONTHLY' => 'monthly',
                    'FREQ=YEARLY' => 'yearly',
                    default => 'custom',
                };
            }

            foreach ($task->items as $item) {
                $this->items[] = [
                    'id' => $item->id,
                    'text' => $item->text,
                    'is_done' => $item->is_done,
                ];
            }
        }
    }

    public function addItem(): void
    {
        $this->items[] = [
            'text' => '',
            'is_done' => false,
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function save(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();

        // Normalize empty strings from selects/inputs to null
        $this->assignee_user_id = $this->assignee_user_id !== '' ? $this->assignee_user_id : null;
        $this->due_date = $this->due_date !== '' ? $this->due_date : null;
        $this->due_time = $this->due_time !== '' ? $this->due_time : null;
        $this->customRrule = $this->customRrule !== '' ? $this->customRrule : null;
        $this->reminder_offset = $this->reminder_offset !== '' ? $this->reminder_offset : null;
        $this->expense_category_id = $this->expense_category_id !== '' ? $this->expense_category_id : null;

        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'assignee_user_id' => [
                'nullable',
                'string',
                Rule::exists('household_members', 'user_id')->where('household_id', $household->id),
            ],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'recurrencePreset' => ['nullable', 'in:none,daily,weekly,monthly,yearly,custom'],
            'customRrule' => ['nullable', 'string', 'max:255'],
            'reminder_offset' => ['nullable', 'string', Rule::enum(TaskReminderOffset::class)],
            'expense_estimate' => ['nullable', 'integer', 'min:0'],
        ];

        if (config('modules.finance', false)) {
            $rules['expense_category_id'] = [
                'nullable',
                'string',
                Rule::exists('fin_categories', 'id')
                    ->where('household_id', $household->id)
                    ->whereNull('deleted_at'),
            ];
        } else {
            $rules['expense_category_id'] = ['nullable', 'string'];
        }

        $this->validate($rules);

        $rrule = match ($this->recurrencePreset) {
            'daily' => 'FREQ=DAILY',
            'weekly' => 'FREQ=WEEKLY',
            'monthly' => 'FREQ=MONTHLY',
            'yearly' => 'FREQ=YEARLY',
            'custom' => $this->customRrule,
            default => null,
        };

        if ($this->taskId !== null) {
            DB::transaction(function () use ($household, $user, $rrule): void {
                // Update existing (strictly scoped to household)
                /** @var Task $task */
                $task = Task::query()
                    ->where('household_id', $household->id)
                    ->findOrFail($this->taskId);

                $tz = $household->timezone ?: 'Asia/Jakarta';
                $task->title = $this->title;
                $task->description = $this->description;
                $task->assignee_user_id = $this->assignee_user_id;
                $task->due_date = $this->due_date ? CarbonImmutable::parse($this->due_date, $tz) : null;
                $task->due_time = $this->due_time;
                $task->priority = TaskPriority::from($this->priority);
                $task->rrule = ! empty($rrule) ? $rrule : null;
                if ($task->rrule !== null && ($task->series_id === null || $task->series_id === '')) {
                    $task->series_id = (string) Str::ulid();
                }
                $task->rotate_assignee = $this->rotate_assignee;
                $task->reminder_offset = $this->reminder_offset !== null ? TaskReminderOffset::from($this->reminder_offset) : null;
                $task->expense_on_complete = $this->expense_on_complete;
                $task->expense_estimate = $this->expense_estimate;
                $task->expense_category_id = $this->expense_category_id;
                $task->save();

                // Sync checklist items strictly scoped to this task
                $existingIds = [];
                foreach ($this->items as $idx => $itemData) {
                    if (trim($itemData['text']) === '') {
                        continue;
                    }
                    if (! empty($itemData['id'])) {
                        /** @var TaskItem $item */
                        $item = $task->items()->whereKey($itemData['id'])->firstOrFail();
                        $item->text = trim($itemData['text']);
                        $item->sort_order = $idx + 1;
                        $item->save();
                        $existingIds[] = $item->id;
                    } else {
                        $newItem = new TaskItem();
                        $newItem->task_id = $task->id;
                        $newItem->text = trim($itemData['text']);
                        $newItem->is_done = false;
                        $newItem->sort_order = $idx + 1;
                        $newItem->save();
                        $existingIds[] = $newItem->id;
                    }
                }
                $task->items()->whereNotIn('id', $existingIds)->delete();

                app(OrganizerReminderSyncService::class)->syncTaskReminder($task, $household, $user);
            });
        } else {
            // Create new
            app(CreateTask::class)->handle($user, [
                'title' => $this->title,
                'description' => $this->description,
                'assignee_user_id' => $this->assignee_user_id,
                'due_date' => $this->due_date,
                'due_time' => $this->due_time,
                'priority' => $this->priority,
                'rrule' => $rrule,
                'rotate_assignee' => $this->rotate_assignee,
                'reminder_offset' => $this->reminder_offset,
                'expense_on_complete' => $this->expense_on_complete,
                'expense_estimate' => $this->expense_estimate,
                'expense_category_id' => $this->expense_category_id,
                'items' => $this->items,
            ]);
        }

        $this->redirect('/organizer/tasks', navigate: true);
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->current();
        $members = HouseholdMember::query()
            ->with('user')
            ->where('household_id', $household->id)
            ->get();

        $gateway = app(FinanceGateway::class);
        $categories = $gateway->expenseCategoryOptions();

        return view('modules.organizer.tasks.form', [
            'members' => $members,
            'categories' => $categories,
        ])->layout('layouts.app', ['title' => $this->taskId ? 'Edit Tugas' : 'Tambah Tugas Baru']);
    }
}
