<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Livewire\Notes;

use App\Core\Support\HouseholdContext;
use App\Modules\Organizer\Models\Note;
use App\Modules\Organizer\Models\NoteCategory;
use App\Modules\Organizer\Models\NoteItem;
use App\Modules\Organizer\Services\NoteCategorySeeder;
use App\Modules\Organizer\Services\NoteReminderSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class Index extends Component
{
    #[Url]
    public string $view = 'active'; // active, archived, trash

    #[Url]
    public string $search = '';

    #[Url]
    public string $selectedLabel = '';

    #[Url]
    public string $selectedCategory = '';

    #[Url]
    public string $contentFilter = 'all'; // all, favorites, media, maps, links, reminders, private

    #[Url]
    public string $sortBy = 'updated_desc'; // updated_desc, created_desc, title_asc, category, reminder_asc

    // Category management modal
    public bool $showCategoryModal = false;
    public string $newCategoryName = '';
    public string $newCategoryColor = 'emerald';
    public string $newCategoryIcon = 'folder';

    public function togglePin(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->where('household_id', $household->id)->findOrFail($noteId);
        $note->is_pinned = ! $note->is_pinned;
        $note->save();
    }

    public function toggleFavorite(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->where('household_id', $household->id)->findOrFail($noteId);
        $note->is_favorite = ! $note->is_favorite;
        $note->save();
    }

    public function archive(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->where('household_id', $household->id)->findOrFail($noteId);
        $note->archived_at = CarbonImmutable::now();
        $note->is_pinned = false;
        $note->save();
        app(NoteReminderSyncService::class)->cancel($note);
    }

    public function unarchive(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->where('household_id', $household->id)->findOrFail($noteId);
        $note->archived_at = null;
        $note->save();
        app(NoteReminderSyncService::class)->sync($note);
    }

    public function delete(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::query()->where('household_id', $household->id)->findOrFail($noteId);
        app(NoteReminderSyncService::class)->cancel($note);
        $note->delete(); // Soft delete
    }

    public function restore(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::onlyTrashed()->where('household_id', $household->id)->findOrFail($noteId);
        $note->restore();
        app(NoteReminderSyncService::class)->sync($note);
    }

    public function forceDeleteNote(string $noteId): void
    {
        $household = app(HouseholdContext::class)->current();
        $note = Note::onlyTrashed()->where('household_id', $household->id)->findOrFail($noteId);
        $note->forceDelete();
    }

    public function toggleItem(string $itemId): void
    {
        $household = app(HouseholdContext::class)->current();
        $userId = auth()->id();

        /** @var NoteItem $item */
        $item = NoteItem::query()
            ->whereHas('note', function (Builder $q) use ($household, $userId): void {
                $q->where('household_id', $household->id)
                    ->where(function (Builder $nq) use ($userId): void {
                        $nq->where('is_private', false);
                        if ($userId !== null) {
                            $nq->orWhere('created_by', $userId);
                        }
                    });
            })
            ->findOrFail($itemId);

        $item->is_done = ! $item->is_done;
        $item->save();
    }

    public function createCategory(): void
    {
        $this->validate([
            'newCategoryName' => ['required', 'string', 'max:60'],
            'newCategoryColor' => ['required', 'in:emerald,amber,sky,purple,rose,indigo,slate'],
            'newCategoryIcon' => ['required', 'string', 'max:40'],
        ]);

        $household = app(HouseholdContext::class)->current();
        $baseSlug = Str::slug(trim($this->newCategoryName)) ?: 'kategori';
        $slug = $baseSlug;
        $suffix = 2;

        while (NoteCategory::query()->where('household_id', $household->id)->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        $nextOrder = ((int) NoteCategory::query()->where('household_id', $household->id)->max('sort_order')) + 1;

        NoteCategory::create([
            'household_id' => $household->id,
            'name' => trim($this->newCategoryName),
            'slug' => $slug,
            'icon' => $this->newCategoryIcon,
            'color' => $this->newCategoryColor,
            'sort_order' => $nextOrder,
        ]);

        $this->newCategoryName = '';
    }

    public function deleteCategory(string $categoryId): void
    {
        $household = app(HouseholdContext::class)->current();
        NoteCategory::query()->where('household_id', $household->id)->whereKey($categoryId)->delete();

        if ($this->selectedCategory === $categoryId) {
            $this->selectedCategory = '';
        }
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->current();
        app(NoteCategorySeeder::class)->ensureDefaults($household);

        $categories = NoteCategory::query()
            ->where('household_id', $household->id)
            ->withCount(['notes' => static function (Builder $q): void {
                $q->whereNull('archived_at');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $query = Note::query()
            ->with(['items', 'links', 'category', 'media', 'creator', 'lastEditor'])
            ->where('household_id', $household->id);

        if ($this->view === 'trash') {
            $query->onlyTrashed();
        } elseif ($this->view === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        if (trim($this->search) !== '') {
            $s = '%' . trim($this->search) . '%';
            $query->where(function (Builder $q) use ($s): void {
                $q->where('title', 'like', $s)
                    ->orWhere('body', 'like', $s)
                    ->orWhere('quick_fields', 'like', $s)
                    ->orWhereHas('items', function (Builder $iq) use ($s): void {
                        $iq->where('text', 'like', $s);
                    })
                    ->orWhereHas('links', function (Builder $lq) use ($s): void {
                        $lq->where('title', 'like', $s)
                            ->orWhere('url', 'like', $s)
                            ->orWhere('description', 'like', $s);
                    });
            });
        }

        if (trim($this->selectedLabel) !== '') {
            $query->whereJsonContains('labels', $this->selectedLabel);
        }

        if ($this->selectedCategory !== '') {
            $query->where('category_id', $this->selectedCategory);
        }

        match ($this->contentFilter) {
            'favorites' => $query->where('is_favorite', true),
            'media' => $query->whereHas('media'),
            'maps' => $query->whereHas('links', static fn (Builder $q) => $q->where('kind', 'google_maps')),
            'links' => $query->whereHas('links'),
            'reminders' => $query->where('reminder_enabled', true),
            'private' => $query->where('is_private', true),
            default => null,
        };

        $query->orderByDesc('is_pinned');

        match ($this->sortBy) {
            'created_desc' => $query->orderByDesc('created_at'),
            'title_asc' => $query->orderByRaw('COALESCE(title, "") ASC'),
            'category' => $query->orderByRaw('category_id IS NULL, category_id ASC')->orderByDesc('updated_at'),
            'reminder_asc' => $query->orderByRaw('reminder_next_at IS NULL, reminder_next_at ASC')->orderByDesc('updated_at'),
            default => $query->orderByDesc('updated_at'),
        };

        $notes = $query->get();

        // Extract all unique labels across household notes
        $allLabels = Note::query()
            ->where('household_id', $household->id)
            ->whereNotNull('labels')
            ->pluck('labels')
            ->flatten()
            ->unique()
            ->values()
            ->all();

        // Calculate vault storage usage (private note media for this household)
        $householdNoteIds = Note::withoutGlobalScope('privacy')
            ->withTrashed()
            ->where('household_id', $household->id)
            ->pluck('id');

        $storageBytes = $householdNoteIds->isNotEmpty()
            ? (int) Media::query()
                ->where('disk', 'note_media')
                ->where('model_type', Note::class)
                ->whereIn('model_id', $householdNoteIds)
                ->sum('size')
            : 0;

        $storageLabel = $storageBytes >= 1048576
            ? number_format($storageBytes / 1048576, 1) . ' MB'
            : number_format($storageBytes / 1024, 0) . ' KB';

        $tz = $household->timezone ?: 'Asia/Jakarta';

        return view('modules.organizer.notes.index', [
            'notes' => $notes,
            'categories' => $categories,
            'allLabels' => $allLabels,
            'storageBytes' => $storageBytes,
            'storageLabel' => $storageLabel,
            'timezone' => $tz,
        ])->layout('layouts.app', ['title' => 'Vault Catatan Keluarga']);
    }
}
