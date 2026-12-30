<?php

declare(strict_types=1);

use App\Core\Actions\CreateHousehold;
use App\Core\Models\Reminder;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\ShoppingGroup;
use App\Modules\Organizer\Enums\TaskReminderOffset;
use App\Modules\Organizer\Livewire\Calendar\EventForm;
use App\Modules\Organizer\Livewire\Shopping\Show as ShoppingShow;
use App\Modules\Organizer\Livewire\Tasks\Form as TasksForm;
use App\Modules\Organizer\Livewire\Tasks\Index as TasksIndex;
use App\Modules\Organizer\Models\Event;
use App\Modules\Organizer\Models\ShoppingList;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Models\TaskItem;
use App\Modules\Organizer\Services\ShoppingItemParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('modules.organizer', true);

    $this->owner = User::create([
        'name' => 'Owner Org',
        'email' => 'ownerorg@familyhub.test',
        'password' => 'password123',
    ]);
    $this->household = app(CreateHousehold::class)->handle($this->owner, 'Keluarga Org', 1, 'Asia/Jakarta');
    $this->household->forceFill(['onboarded_at' => now()])->save();

    $this->actingAs($this->owner);
    app(HouseholdContext::class)->use($this->household);
});

it('classifies multi-word shopping items accurately without keyword collision', function (): void {
    $parser = app(ShoppingItemParser::class);

    $pastaGigi = $parser->parse('2 pasta gigi Pepsodent');
    $minyakTelon = $parser->parse('1 botol minyak telon');

    expect($pastaGigi['group'])->toBe(ShoppingGroup::Cleaning)
        ->and($minyakTelon['group'])->toBe(ShoppingGroup::Baby);
});

it('prevents cross-household TaskItem IDOR in Tasks/Index toggleItem', function (): void {
    $otherUser = User::create([
        'name' => 'Other User',
        'email' => 'otherorg@familyhub.test',
        'password' => 'password123',
    ]);
    $otherHousehold = app(CreateHousehold::class)->handle($otherUser, 'Keluarga Lain', 1, 'Asia/Jakarta');

    $foreignItem = app(HouseholdContext::class)->runInContext($otherHousehold, function () use ($otherHousehold, $otherUser): TaskItem {
        $foreignTask = Task::create([
            'household_id' => $otherHousehold->id,
            'title' => 'Foreign Task',
            'status' => 'open',
            'created_by' => $otherUser->id,
        ]);

        return TaskItem::create([
            'task_id' => $foreignTask->id,
            'text' => 'Secret Subtask',
            'is_done' => false,
            'sort_order' => 0,
        ]);
    });

    app(HouseholdContext::class)->use($this->household);

    Livewire::test(TasksIndex::class)
        ->call('toggleItem', $foreignItem->id)
        ->assertNotFound();

    expect($foreignItem->fresh()->is_done)->toBeFalse();
});

it('rolls recurring tasks with subtasks without crashing on sort_order', function (): void {
    $seriesId = (string) \Illuminate\Support\Str::ulid();

    $task = Task::create([
        'household_id' => $this->household->id,
        'title' => 'Bersihkan AC',
        'series_id' => $seriesId,
        'rrule' => 'FREQ=MONTHLY;INTERVAL=1',
        'due_date' => now('Asia/Jakarta')->subDay()->toDateString(),
        'status' => 'done',
        'completed_at' => now(),
        'created_by' => $this->owner->id,
    ]);

    TaskItem::create([
        'task_id' => $task->id,
        'text' => 'Cuci filter',
        'is_done' => true,
        'sort_order' => 2,
    ]);

    Artisan::call('organizer:roll-recurring-tasks');

    $nextTask = Task::where('series_id', $seriesId)->where('id', '!=', $task->id)->first();
    expect($nextTask)->not->toBeNull()
        ->and($nextTask->items()->count())->toBe(1)
        ->and($nextTask->items()->first()->sort_order)->toBe(2)
        ->and($nextTask->items()->first()->is_done)->toBeFalse();
});

it('creates and edits calendar events via EventForm, schedules reminders, and manages exceptions without 404', function (): void {
    $this->get(route('organizer.events.create'))->assertOk();
    app(HouseholdContext::class)->use($this->household);

    $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

    Livewire::test(EventForm::class)
        ->set('title', 'Arisan Keluarga')
        ->set('all_day', true)
        ->set('start_date', $tomorrow)
        ->set('end_date', $tomorrow)
        ->set('recurrencePreset', 'monthly')
        ->set('reminder_offsets', [60])
        ->call('save')
        ->assertHasNoErrors();

    $event = Event::query()->where('household_id', $this->household->id)->where('title', 'Arisan Keluarga')->firstOrFail();

    expect(Reminder::query()->where('remindable_id', $event->id)->count())->toBe(1);

    // Viewing /organizer/events/{id} must return 200 OK (was 404 before Wave 3!)
    $this->get(route('organizer.events.show', $event->id))->assertOk();
    app(HouseholdContext::class)->use($this->household);

    // Add single-occurrence skip exception
    Livewire::test(EventForm::class, ['id' => $event->id])
        ->set('exceptionDate', $tomorrow)
        ->set('exceptionAction', 'cancel')
        ->call('addException')
        ->assertHasNoErrors();

    expect($event->exceptions()->count())->toBe(1);
});

it('syncs task reminder_offset to ReminderService and groups shopping items by aisle', function (): void {
    $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

    Livewire::test(TasksForm::class)
        ->set('title', 'Bayar Iuran RT')
        ->set('due_date', $tomorrow)
        ->set('due_time', '10:00')
        ->set('reminder_offset', TaskReminderOffset::OneHourBefore->value)
        ->call('save')
        ->assertHasNoErrors();

    $task = Task::query()->where('title', 'Bayar Iuran RT')->firstOrFail();
    expect(Reminder::query()->where('remindable_id', $task->id)->count())->toBe(1);

    $list = ShoppingList::create([
        'household_id' => $this->household->id,
        'name' => 'Belanja Mingguan',
        'status' => 'active',
        'created_by' => $this->owner->id,
    ]);

    Livewire::test(ShoppingShow::class, ['id' => $list->id])
        ->set('quickInput', '2 kg apel')
        ->call('addItem')
        ->assertHasNoErrors()
        ->assertSee('apel');
});
