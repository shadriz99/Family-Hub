<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Notes;

use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\EventKind;
use App\Modules\Organizer\Enums\NoteType;
use App\Modules\Organizer\Enums\TaskPriority;
use App\Modules\Organizer\Enums\TaskStatus;
use App\Modules\Organizer\Models\Event;
use App\Modules\Organizer\Models\Note;
use App\Modules\Organizer\Models\NoteCategory;
use App\Modules\Organizer\Models\NoteItem;
use App\Modules\Organizer\Models\NoteLink;
use App\Modules\Organizer\Models\Task;
use App\Modules\Organizer\Services\NoteCategorySeeder;
use App\Modules\Organizer\Services\NoteLinkInspector;
use App\Modules\Organizer\Services\NoteReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Editor extends Component
{
    #[Locked]
    public ?string $noteId = null;
    #[Locked]
    public bool $canTogglePrivate = true;

    public string $type = 'text'; // text, checklist
    public string $categoryId = '';
    public string $title = '';
    public string $body = '';
    public string $color = 'default';
    public string $labelsInput = '';
    public bool $is_pinned = false;
    public bool $is_favorite = false;
    public bool $is_private = false;

    /** @var array<int, array{id?: string, text: string, is_done: bool}> */
    public array $items = [];

    // Checklist fast input
    public string $newItemText = '';

    /** @var array<int, array{label: string, value: string, sensitive: bool}> */
    public array $quickFields = [];
    public string $newFieldLabel = '';
    public string $newFieldValue = '';
    public bool $newFieldSensitive = false;

    // Links & Google Maps
    /** @var array<int, array{id: string, url: string, title: string|null, kind: string, description: string|null, latitude: float|null, longitude: float|null}> */
    public array $links = [];
    public string $newLinkUrl = '';
    public string $newLinkTitle = '';
    public string $newLinkDescription = '';
    public bool $fetchLinkTitle = true;
    public ?string $linkError = null;

    // Regular reminder settings
    public bool $reminder_enabled = false;
    public string $reminder_date = '';
    public string $reminder_time = '08:00';
    public string $reminder_rrule = '';
    public string $reminder_audience = 'household';

    // Concurrency / Conflict handling
    public ?string $loadedUpdatedAt = null;
    public bool $showConflictDialog = false;
    public ?string $conflictEditorName = null;
    public ?string $conflictUpdatedAt = null;
    public ?string $serverBody = null;

    public bool $isSaved = true;
    public bool $wasAutosaved = false;
    public ?string $lastSavedAt = null;
    public bool $showPreview = false;

    public function mount(?string $id = null): void
    {
        $household = app(HouseholdContext::class)->current();
        app(NoteCategorySeeder::class)->ensureDefaults($household);
        $tz = $household->timezone ?: 'Asia/Jakarta';
        $this->reminder_date = CarbonImmutable::now($tz)->addDay()->toDateString();

        if ($id !== null && $id !== 'create') {
            $note = Note::query()
                ->where('household_id', $household->id)
                ->with(['items', 'links'])
                ->findOrFail($id);

            $this->noteId = $note->id;
            $this->canTogglePrivate = $note->created_by === auth()->id();
            $this->categoryId = $note->category_id ?? '';
            $this->type = $note->type->value;
            $this->title = $note->title ?? '';
            $this->body = $note->body ?? '';
            $this->color = $note->color;
            $this->labelsInput = ! empty($note->labels) ? implode(', ', $note->labels) : '';
            $this->is_pinned = $note->is_pinned;
            $this->is_favorite = $note->is_favorite;
            $this->is_private = $note->is_private;
            $this->loadedUpdatedAt = $note->updated_at?->toISOString();
            $this->lastSavedAt = $note->updated_at?->setTimezone($tz)->format('H:i');

            $this->reminder_enabled = $note->reminder_enabled;
            $this->reminder_rrule = $note->reminder_rrule ?? '';
            $this->reminder_time = $note->reminder_time ?: '08:00';
            $this->reminder_audience = $note->reminder_audience ?: 'household';
            if ($note->reminder_next_at !== null) {
                $localRemind = $note->reminder_next_at->setTimezone($tz);
                $this->reminder_date = $localRemind->toDateString();
                $this->reminder_time = $note->reminder_time ?: $localRemind->format('H:i');
            }

            if (is_array($note->quick_fields)) {
                foreach ($note->quick_fields as $field) {
                    $this->quickFields[] = [
                        'label' => $field['label'],
                        'value' => $field['value'],
                        'sensitive' => (bool) ($field['sensitive'] ?? false),
                    ];
                }
            }

            foreach ($note->items as $item) {
                $this->items[] = [
                    'id' => $item->id,
                    'text' => $item->text,
                    'is_done' => $item->is_done,
                ];
            }

            $this->loadLinks($note);
        }
    }

    public function updated(string $propertyName): void
    {
        $ignored = [
            'showPreview',
            'newItemText',
            'showConflictDialog',
            'newLinkUrl',
            'newLinkTitle',
            'newLinkDescription',
            'fetchLinkTitle',
            'linkError',
            'newFieldLabel',
            'newFieldValue',
            'newFieldSensitive',
        ];

        if (in_array($propertyName, $ignored, true)) {
            return;
        }

        if ($propertyName === 'is_private' && $this->is_private) {
            $this->reminder_audience = 'creator';
        }

        $this->isSaved = false;
        $this->wasAutosaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function applyTemplate(string $template): void
    {
        if ($this->noteId !== null) {
            return;
        }

        $household = app(HouseholdContext::class)->current();
        app(NoteCategorySeeder::class)->ensureDefaults($household);
        $categoriesBySlug = NoteCategory::query()
            ->where('household_id', $household->id)
            ->pluck('id', 'slug');

        match ($template) {
            'place' => (function () use ($categoriesBySlug): void {
                $this->type = 'text';
                $this->categoryId = (string) ($categoriesBySlug['tempat-wisata'] ?? '');
                $this->color = 'green';
                $this->title = 'Tempat Baru';
                $this->body = "### Ringkasan\n- Jam buka:\n- Kisaran harga:\n- Catatan favorit:\n\nTempel link Google Maps di bagian **Link & Lokasi Maps** di bawah.";
                $this->quickFields = [
                    ['label' => 'Alamat', 'value' => '', 'sensitive' => false],
                    ['label' => 'Telepon / WA', 'value' => '', 'sensitive' => false],
                ];
            })(),
            'recipe' => (function () use ($categoriesBySlug): void {
                $this->type = 'text';
                $this->categoryId = (string) ($categoriesBySlug['resep-kuliner'] ?? '');
                $this->color = 'yellow';
                $this->title = 'Resep Baru';
                $this->body = "### Bahan-bahan\n- \n- \n\n### Langkah Memasak\n1. \n2. \n\n### Tips\n- ";
            })(),
            'info' => (function () use ($categoriesBySlug): void {
                $this->type = 'text';
                $this->categoryId = (string) ($categoriesBySlug['info-dokumen'] ?? '');
                $this->color = 'blue';
                $this->title = 'Info Penting';
                $this->body = 'Simpan data penting rumah tangga di kolom Info Cepat agar mudah disalin.';
                $this->quickFields = [
                    ['label' => 'Nama Wi-Fi', 'value' => '', 'sensitive' => false],
                    ['label' => 'Password Wi-Fi', 'value' => '', 'sensitive' => true],
                    ['label' => 'Nomor Darurat', 'value' => '', 'sensitive' => false],
                ];
            })(),
            'wishlist' => (function () use ($categoriesBySlug): void {
                $this->type = 'checklist';
                $this->categoryId = (string) ($categoriesBySlug['ide-wishlist'] ?? '');
                $this->color = 'purple';
                $this->title = 'Wishlist Keluarga';
                $this->items = [
                    ['text' => 'Contoh item wishlist', 'is_done' => false],
                ];
            })(),
            default => null,
        };

        $this->isSaved = false;
    }

    public function togglePreview(): void
    {
        $this->showPreview = ! $this->showPreview;
    }

    public function autosave(): void
    {
        if ($this->noteId === null || $this->showConflictDialog) {
            return;
        }

        $this->save(isAutosave: true);
    }

    public function addChecklistItem(): void
    {
        if (trim($this->newItemText) === '') {
            return;
        }

        $this->items[] = [
            'text' => trim($this->newItemText),
            'is_done' => false,
        ];
        $this->newItemText = '';
        $this->isSaved = false;
        $this->wasAutosaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function removeChecklistItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->isSaved = false;
        $this->wasAutosaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function clearCompletedItems(): void
    {
        $this->items = array_values(array_filter($this->items, fn ($item) => empty($item['is_done'])));
        $this->isSaved = false;
        $this->wasAutosaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function addQuickField(): void
    {
        $label = trim($this->newFieldLabel);
        $value = trim($this->newFieldValue);

        if ($label === '' || $value === '') {
            return;
        }

        $this->quickFields[] = [
            'label' => $label,
            'value' => $value,
            'sensitive' => $this->newFieldSensitive,
        ];
        $this->newFieldLabel = '';
        $this->newFieldValue = '';
        $this->newFieldSensitive = false;
        $this->isSaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function removeQuickField(int $index): void
    {
        unset($this->quickFields[$index]);
        $this->quickFields = array_values($this->quickFields);
        $this->isSaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function toggleQuickFieldSensitive(int $index): void
    {
        if (! isset($this->quickFields[$index])) {
            return;
        }

        $this->quickFields[$index]['sensitive'] = ! $this->quickFields[$index]['sensitive'];
        $this->isSaved = false;

        if ($this->noteId !== null && ! $this->showConflictDialog) {
            $this->autosave();
        }
    }

    public function addLink(NoteLinkInspector $inspector): void
    {
        $this->linkError = null;

        try {
            $info = $inspector->inspect($this->newLinkUrl, $this->fetchLinkTitle);
        } catch (InvalidArgumentException $e) {
            $this->linkError = $e->getMessage();

            return;
        }

        $household = app(HouseholdContext::class)->current();

        // Ensure draft note exists before attaching link
        if ($this->noteId === null) {
            $this->save();
            if ($this->noteId === null) {
                return;
            }
        }

        /** @var Note $note */
        $note = Note::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->noteId);

        $title = trim($this->newLinkTitle) !== ''
            ? trim($this->newLinkTitle)
            : $info['title'];
        $description = trim($this->newLinkDescription) !== ''
            ? trim($this->newLinkDescription)
            : null;

        $nextOrder = ((int) $note->links()->max('sort_order')) + 1;

        NoteLink::create([
            'household_id' => $household->id,
            'note_id' => $note->id,
            'url' => $info['url'],
            'title' => $title,
            'kind' => $info['kind'],
            'description' => $description,
            'latitude' => $info['latitude'],
            'longitude' => $info['longitude'],
            'sort_order' => $nextOrder,
        ]);

        // Auto-suggest category when adding Google Maps link and no category selected
        if ($info['kind'] === 'google_maps' && $note->category_id === null) {
            $mapsCat = NoteCategory::query()
                ->where('household_id', $household->id)
                ->where('slug', 'tempat-wisata')
                ->first();
            if ($mapsCat !== null) {
                $note->category_id = $mapsCat->id;
                $note->save();
                $this->categoryId = $mapsCat->id;
            }
        }

        $this->newLinkUrl = '';
        $this->newLinkTitle = '';
        $this->newLinkDescription = '';
        $this->loadLinks($note->fresh(['links']) ?? $note);
        $this->loadedUpdatedAt = $note->fresh()?->updated_at?->toISOString();
    }

    public function removeLink(string $linkId): void
    {
        if ($this->noteId === null) {
            return;
        }

        $household = app(HouseholdContext::class)->current();
        /** @var Note $note */
        $note = Note::query()
            ->where('household_id', $household->id)
            ->findOrFail($this->noteId);

        NoteLink::query()
            ->where('household_id', $household->id)
            ->where('note_id', $note->id)
            ->whereKey($linkId)
            ->delete();

        $this->loadLinks($note->fresh(['links']) ?? $note);
    }

    public function save(bool $isAutosave = false): void
    {
        $household = app(HouseholdContext::class)->current();

        $this->validate([
            'type' => ['required', 'in:text,checklist'],
            'categoryId' => [
                'nullable',
                'string',
                $this->categoryId !== ''
                    ? Rule::exists('org_note_categories', 'id')->where('household_id', $household->id)
                    : 'nullable',
            ],
            'title' => ['nullable', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:20000'],
            'color' => ['required', 'in:default,yellow,green,blue,pink,purple'],
            'reminder_enabled' => ['boolean'],
            'reminder_date' => [$this->reminder_enabled ? 'required' : 'nullable', 'date'],
            'reminder_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'reminder_rrule' => ['nullable', 'string', 'max:120'],
            'reminder_audience' => ['required', 'in:household,creator'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $tz = $household->timezone ?: 'Asia/Jakarta';

        // Process labels (max 5)
        $labels = array_filter(array_map('trim', explode(',', $this->labelsInput)));
        $labels = array_slice(array_unique($labels), 0, 5);

        $sanitizedFields = array_values(array_filter(array_map(
            static fn (array $f): array => [
                'label' => trim($f['label']),
                'value' => trim($f['value']),
                'sensitive' => $f['sensitive'],
            ],
            $this->quickFields,
        ), static fn (array $f): bool => $f['label'] !== '' || $f['value'] !== ''));

        $reminderNextAtUtc = null;
        $reminderTime = $this->reminder_time !== '' ? substr($this->reminder_time, 0, 5) : '08:00';
        if ($this->reminder_enabled && $this->reminder_date !== '') {
            $localDt = CarbonImmutable::parse("{$this->reminder_date} {$reminderTime}:00", $tz);
            $reminderNextAtUtc = $localDt->setTimezone('UTC');
        }

        $effectiveAudience = $this->is_private ? 'creator' : $this->reminder_audience;

        if ($this->noteId !== null) {
            /** @var Note $note */
            $note = Note::query()
                ->where('household_id', $household->id)
                ->findOrFail($this->noteId);

            // Check edit conflict: if updated_at changed on server since loaded
            if ($this->loadedUpdatedAt !== null && $note->updated_at) {
                $serverIso = $note->updated_at->toISOString();
                if ($serverIso !== $this->loadedUpdatedAt && $note->last_edited_by !== $user->id) {
                    $this->conflictEditorName = $note->lastEditor !== null ? $note->lastEditor->name : 'Pasangan Anda';
                    $this->conflictUpdatedAt = $note->updated_at->diffForHumans();
                    $this->serverBody = $note->body;
                    $this->showConflictDialog = true;

                    return;
                }
            }

            DB::transaction(function () use ($note, $user, $labels, $sanitizedFields, $reminderNextAtUtc, $reminderTime, $effectiveAudience): void {
                $note->category_id = $this->categoryId !== '' ? $this->categoryId : null;
                $note->type = NoteType::from($this->type);
                $note->title = $this->title !== '' ? $this->title : null;
                $note->body = $this->body !== '' ? $this->body : null;
                $note->quick_fields = $sanitizedFields !== [] ? $sanitizedFields : null;
                $note->color = $this->color;
                $note->labels = ! empty($labels) ? $labels : null;
                $note->is_pinned = $this->is_pinned;
                $note->is_favorite = $this->is_favorite;

                // Only the note creator may change the privacy flag on an existing note
                if ($note->created_by === $user->id) {
                    $note->is_private = $this->is_private;
                } else {
                    $this->is_private = $note->is_private;
                }

                $note->reminder_enabled = $this->reminder_enabled;
                $note->reminder_rrule = $this->reminder_enabled && $this->reminder_rrule !== '' ? $this->reminder_rrule : null;
                $note->reminder_time = $this->reminder_enabled ? $reminderTime : null;
                $note->reminder_next_at = $this->reminder_enabled ? $reminderNextAtUtc : null;
                $note->reminder_audience = $note->is_private ? 'creator' : $effectiveAudience;

                $note->last_edited_by = $user->id;
                $note->save();

                $this->syncChecklistItems($note);
            });

            $note = $note->fresh() ?? $note;
            app(NoteReminderSyncService::class)->sync($note, $user);
            $this->loadedUpdatedAt = $note->updated_at?->toISOString();
        } else {
            $note = DB::transaction(function () use ($household, $user, $labels, $sanitizedFields, $reminderNextAtUtc, $reminderTime, $effectiveAudience): Note {
                $note = new Note();
                $note->household_id = $household->id;
                $note->category_id = $this->categoryId !== '' ? $this->categoryId : null;
                $note->created_by = $user->id;
                $note->last_edited_by = $user->id;
                $note->type = NoteType::from($this->type);
                $note->title = $this->title !== '' ? $this->title : null;
                $note->body = $this->body !== '' ? $this->body : null;
                $note->quick_fields = $sanitizedFields !== [] ? $sanitizedFields : null;
                $note->color = $this->color;
                $note->labels = ! empty($labels) ? $labels : null;
                $note->is_pinned = $this->is_pinned;
                $note->is_favorite = $this->is_favorite;
                $note->is_private = $this->is_private;
                $note->reminder_enabled = $this->reminder_enabled;
                $note->reminder_rrule = $this->reminder_enabled && $this->reminder_rrule !== '' ? $this->reminder_rrule : null;
                $note->reminder_time = $this->reminder_enabled ? $reminderTime : null;
                $note->reminder_next_at = $this->reminder_enabled ? $reminderNextAtUtc : null;
                $note->reminder_audience = $this->is_private ? 'creator' : $effectiveAudience;
                $note->save();

                $this->noteId = $note->id;
                $this->canTogglePrivate = true;
                $this->syncChecklistItems($note);

                return $note;
            });

            $note = $note->fresh() ?? $note;
            app(NoteReminderSyncService::class)->sync($note, $user);
            $this->loadedUpdatedAt = $note->updated_at?->toISOString();
        }

        $this->lastSavedAt = CarbonImmutable::now($tz)->format('H:i');
        $this->wasAutosaved = $isAutosave;
        $this->isSaved = true;
    }

    public function convertToTask(): void
    {
        if ($this->noteId === null) {
            $this->save();
            if ($this->noteId === null) {
                return;
            }
        }

        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->with('links')->where('household_id', $household->id)->findOrFail($this->noteId);

        $description = $this->buildExportDescription($note);
        $tz = $household->timezone ?: 'Asia/Jakarta';

        $task = Task::create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'title' => $note->title ?: 'Tugas dari Catatan',
            'description' => $description !== '' ? $description : null,
            'due_date' => $note->reminder_next_at?->setTimezone($tz)->toDateString(),
            'priority' => TaskPriority::Normal,
            'status' => TaskStatus::Open,
            'sort_order' => 0,
        ]);

        $this->redirect(route('organizer.tasks.edit', $task->id), navigate: true);
    }

    public function convertToEvent(): void
    {
        if ($this->noteId === null) {
            $this->save();
            if ($this->noteId === null) {
                return;
            }
        }

        /** @var User $user */
        $user = auth()->user();
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->with('links')->where('household_id', $household->id)->findOrFail($this->noteId);

        $tz = $household->timezone ?: 'Asia/Jakarta';
        $startDate = $note->reminder_next_at?->setTimezone($tz)->toDateString() ?? CarbonImmutable::now($tz)->toDateString();
        $mapsLink = $note->links->firstWhere('kind', 'google_maps');

        $event = Event::create([
            'household_id' => $household->id,
            'created_by' => $user->id,
            'kind' => EventKind::Event,
            'title' => $note->title ?: 'Acara dari Catatan',
            'description' => $this->buildExportDescription($note) ?: null,
            'location' => $mapsLink !== null ? ($mapsLink->title ?: $mapsLink->url) : null,
            'all_day' => true,
            'start_date' => $startDate,
            'end_date' => $startDate,
        ]);

        $this->redirect(route('organizer.events.show', $event->id), navigate: true);
    }

    public function overwriteConflict(): void
    {
        $this->showConflictDialog = false;
        $this->loadedUpdatedAt = null; // force bypass
        $this->save();
    }

    public function saveAsCopy(): void
    {
        $this->showConflictDialog = false;
        $this->noteId = null;
        $this->canTogglePrivate = true;
        $this->items = array_map(
            static fn (array $item): array => [
                'text' => $item['text'],
                'is_done' => $item['is_done'],
            ],
            $this->items,
        );
        $this->title = $this->title . ' (Salinan)';
        $this->save();
        $this->redirect("/organizer/notes/{$this->noteId}", navigate: true);
    }

    private function buildExportDescription(Note $note): string
    {
        $parts = [];
        if ($note->body !== null && trim($note->body) !== '') {
            $parts[] = trim($note->body);
        }

        if ($note->links->isNotEmpty()) {
            $linkLines = $note->links->map(
                static fn (NoteLink $l): string => '- ' . ($l->title ? "{$l->title}: " : '') . $l->url,
            )->all();
            $parts[] = "Tautan:\n" . implode("\n", $linkLines);
        }

        return implode("\n\n", $parts);
    }

    private function loadLinks(Note $note): void
    {
        $this->links = $note->links->map(static fn (NoteLink $l): array => [
            'id' => $l->id,
            'url' => $l->url,
            'title' => $l->title,
            'kind' => $l->kind,
            'description' => $l->description,
            'latitude' => $l->latitude,
            'longitude' => $l->longitude,
        ])->values()->all();
    }

    private function syncChecklistItems(Note $note): void
    {
        if ($this->type !== 'checklist') {
            return;
        }

        $existingIds = [];
        foreach ($this->items as $idx => $itemData) {
            $text = trim($itemData['text']);
            if ($text === '') {
                continue;
            }

            if (! empty($itemData['id'])) {
                /** @var NoteItem $item */
                $item = $note->items()->whereKey($itemData['id'])->firstOrFail();
                $item->text = $text;
                $item->is_done = (bool) $itemData['is_done'];
                $item->sort_order = $idx + 1;
                $item->save();
                $existingIds[] = $item->id;
            } else {
                $newItem = new NoteItem();
                $newItem->note_id = $note->id;
                $newItem->text = $text;
                $newItem->is_done = (bool) $itemData['is_done'];
                $newItem->sort_order = $idx + 1;
                $newItem->save();
                $this->items[$idx]['id'] = $newItem->id;
                $existingIds[] = $newItem->id;
            }
        }

        $note->items()->whereNotIn('id', $existingIds)->delete();
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->current();
        $categories = NoteCategory::query()
            ->where('household_id', $household->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('modules.organizer.notes.editor', [
            'categories' => $categories,
        ])->layout('layouts.app', ['title' => $this->title ?: 'Editor Catatan']);
    }
}
