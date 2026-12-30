<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services\Telegram;

use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Actions\CreateTask;
use App\Modules\Organizer\Enums\ShoppingListStatus;
use App\Modules\Organizer\Enums\TaskPriority;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\ShoppingItem;
use App\Modules\Organizer\Models\ShoppingList;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Services\ShoppingItemParser;
use Carbon\CarbonImmutable;

final class TelegramOrganizerHandler
{
    public function __construct(
        private readonly HouseholdContext $context,
        private readonly ShoppingItemParser $shoppingParser,
        private readonly CreateTask $createTask,
    ) {
    }

    /**
     * Add one or more items (comma/newline separated) to the household's active shopping list.
     *
     * @return array{status: string, message: string, reply: string}
     */
    public function handleAddShoppingItem(Household $household, User $user, string $rawInput): array
    {
        $input = trim($rawInput);
        if ($input === '') {
            return [
                'status' => 'invalid_input',
                'message' => 'Missing shopping item.',
                'reply' => "🛒 <b>Cara tambah daftar belanja:</b>\n"
                    . "• <code>/beli telur 2 kg</code>\n"
                    . "• <code>/beli susu 1 liter, roti tawar, sabun 2 pcs</code>",
            ];
        }

        $entries = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $input) ?: []),
            static fn (string $v): bool => $v !== ''
        ));

        $addedLines = $this->context->runInContext($household, function () use ($household, $user, $entries): array {
            $list = ShoppingList::query()
                ->where('household_id', $household->id)
                ->where('status', ShoppingListStatus::Active)
                ->latest('created_at')
                ->first();

            if ($list === null) {
                $list = ShoppingList::create([
                    'household_id' => $household->id,
                    'created_by' => $user->id,
                    'name' => 'Daftar Belanja',
                    'status' => ShoppingListStatus::Active,
                ]);
            }

            $maxSort = (int) ($list->items()->max('sort_order') ?? 0);
            $lines = [];

            foreach ($entries as $entry) {
                $parsed = $this->shoppingParser->parse($entry);
                if ($parsed['name'] === '') {
                    continue;
                }

                $maxSort++;
                $item = ShoppingItem::create([
                    'shopping_list_id' => $list->id,
                    'name' => mb_convert_case($parsed['name'], MB_CASE_TITLE, 'UTF-8'),
                    'quantity' => $parsed['quantity'],
                    'unit' => $parsed['unit'],
                    'group' => $parsed['group'],
                    'is_checked' => false,
                    'sort_order' => $maxSort,
                ]);

                $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');
                $unit = $item->unit !== null ? ' ' . e($item->unit) : '';
                $lines[] = '• <b>' . e($item->name) . "</b> ({$qty}{$unit}) — <i>" . e($item->group->label()) . '</i>';
            }

            return ['list_name' => $list->name, 'lines' => $lines];
        });

        if (empty($addedLines['lines'])) {
            return [
                'status' => 'invalid_input',
                'message' => 'No valid shopping items parsed.',
                'reply' => '⚠️ Tidak ada item belanja yang dapat ditambahkan.',
            ];
        }

        $listName = e((string) $addedLines['list_name']);
        $reply = "🛒 <b>Ditambahkan ke {$listName}:</b>\n\n"
            . implode("\n", $addedLines['lines'])
            . "\n\nKetik <code>/belanja</code> untuk melihat seluruh daftar.";

        return [
            'status' => 'shopping_added',
            'message' => 'Shopping items added.',
            'reply' => $reply,
        ];
    }

    /**
     * Format active shopping list items.
     */
    public function formatShoppingList(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $list = ShoppingList::query()
                ->with(['items'])
                ->where('household_id', $household->id)
                ->where('status', ShoppingListStatus::Active)
                ->latest('created_at')
                ->first();

            if ($list === null) {
                return "🛒 <b>Daftar Belanja</b>\n\n<i>Belum ada daftar belanja aktif.</i>\nTambah item dengan <code>/beli telur 2 kg</code>.";
            }

            $unchecked = $list->items->where('is_checked', false);
            $checkedCount = $list->items->where('is_checked', true)->count();

            $lines = ['🛒 <b>' . e($list->name) . '</b>'];
            if ($unchecked->isEmpty()) {
                $lines[] = '';
                $lines[] = '<i>Semua item sudah dibeli!</i>';

                return implode("\n", $lines);
            }

            $lines[] = "<i>{$unchecked->count()} belum dibeli" . ($checkedCount > 0 ? " · {$checkedCount} selesai" : '') . '</i>';
            $lines[] = '';

            $grouped = $unchecked->groupBy(static fn (ShoppingItem $item): string => $item->group->label());
            foreach ($grouped as $groupLabel => $groupItems) {
                $lines[] = '<b>' . e($groupLabel) . ':</b>';
                foreach ($groupItems->take(10) as $item) {
                    $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');
                    $unit = $item->unit !== null ? ' ' . e($item->unit) : '';
                    $lines[] = '☐ ' . e($item->name) . " ({$qty}{$unit})";
                }
            }

            return implode("\n", $lines);
        });
    }

    /**
     * Handle `/tugas` (list open tasks) or `/tugas <title>` (create new task).
     *
     * @return array{status: string, message: string, reply: string}
     */
    public function handleTaskCommand(Household $household, User $user, string $rawInput): array
    {
        $input = trim($rawInput);
        if ($input === '') {
            return [
                'status' => 'tasks_listed',
                'message' => 'Open tasks listed.',
                'reply' => $this->formatOpenTasks($household),
            ];
        }

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);

        $priority = TaskPriority::Normal;
        if (preg_match('/(?:!penting|!high|\burgent\b|\bpenting\b)/i', $input)) {
            $priority = TaskPriority::High;
            $input = trim((string) preg_replace('/(?:!penting|!high|\burgent\b|\bpenting\b)/i', '', $input));
        }

        $dueDate = null;
        if (preg_match('/\b(?:besok|tomorrow)\b/i', $input)) {
            $dueDate = $now->addDay()->toDateString();
            $input = trim((string) preg_replace('/\b(?:besok|tomorrow)\b/i', '', $input));
        } elseif (preg_match('/\b(?:hari\s+ini|today)\b/i', $input)) {
            $dueDate = $now->toDateString();
            $input = trim((string) preg_replace('/\b(?:hari\s+ini|today)\b/i', '', $input));
        }

        $title = trim((string) preg_replace('/\s+/', ' ', $input));
        if ($title === '') {
            return [
                'status' => 'invalid_input',
                'message' => 'Empty task title.',
                'reply' => "⚠️ Judul tugas tidak boleh kosong.\nContoh: <code>/tugas servis AC besok !penting</code>",
            ];
        }

        $task = $this->context->runInContext($household, function () use ($user, $title, $dueDate, $priority): Task {
            return $this->createTask->handle($user, [
                'title' => $title,
                'due_date' => $dueDate,
                'priority' => $priority,
            ]);
        });

        $meta = [];
        if ($task->due_date !== null) {
            $meta[] = '📅 ' . $task->due_date->format('d M Y');
        }
        if ($task->priority === TaskPriority::High) {
            $meta[] = '🔴 Prioritas Tinggi';
        }
        $metaLine = ! empty($meta) ? "\n" . implode(' · ', $meta) : '';

        return [
            'status' => 'task_created',
            'message' => 'Task created.',
            'reply' => '✅ <b>Tugas Ditambahkan:</b>' . "\n• " . e($task->title) . $metaLine,
        ];
    }

    public function formatOpenTasks(Household $household): string
    {
        return $this->context->runInContext($household, function () use ($household): string {
            $tz = $household->timezone ?: 'Asia/Jakarta';
            $today = CarbonImmutable::now($tz)->startOfDay();

            $tasks = Task::query()
                ->where('household_id', $household->id)
                ->where('status', TaskStatus::Open)
                ->orderByRaw('due_date IS NULL')
                ->orderBy('due_date')
                ->latest('created_at')
                ->take(10)
                ->get();

            $lines = ['✅ <b>Daftar Tugas Aktif</b>', ''];

            if ($tasks->isEmpty()) {
                $lines[] = '<i>Tidak ada tugas terbuka saat ini.</i>';
                $lines[] = 'Tambah tugas: <code>/tugas bayar IPL besok !penting</code>';

                return implode("\n", $lines);
            }

            foreach ($tasks as $task) {
                $prioIcon = $task->priority === TaskPriority::High ? '🔴' : '▫️';
                $dueBadge = '';
                if ($task->due_date !== null) {
                    $due = CarbonImmutable::parse($task->due_date)->startOfDay();
                    $dueBadge = $due->lessThan($today)
                        ? ' <i>(⚠️ Terlambat ' . $due->format('d/m') . ')</i>'
                        : ($due->equalTo($today) ? ' <i>(Hari ini)</i>' : ' <i>(' . $due->format('d/m') . ')</i>');
                }
                $lines[] = "{$prioIcon} " . e($task->title) . $dueBadge;
            }

            $lines[] = '';
            $lines[] = '<i>Tambah tugas baru: <code>/tugas judul tugas besok</code></i>';

            return implode("\n", $lines);
        });
    }
}
