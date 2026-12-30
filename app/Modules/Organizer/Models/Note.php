<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Models;

use App\Core\Support\BelongsToHousehold;
use App\Models\User;
use App\Modules\Organizer\Enums\NoteType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property string $id
 * @property string $household_id
 * @property string|null $category_id
 * @property string $created_by
 * @property NoteType $type
 * @property string|null $title
 * @property string|null $body
 * @property array<int, array{label: string, value: string, sensitive?: bool}>|null $quick_fields
 * @property string $color
 * @property array<string>|null $labels
 * @property bool $is_pinned
 * @property bool $is_favorite
 * @property bool $is_private
 * @property bool $reminder_enabled
 * @property string|null $reminder_rrule
 * @property string|null $reminder_time
 * @property CarbonImmutable|null $reminder_next_at
 * @property string $reminder_audience
 * @property CarbonImmutable|null $archived_at
 * @property string|null $last_edited_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read NoteCategory|null $category
 * @property-read Collection<int, NoteItem> $items
 * @property-read Collection<int, NoteLink> $links
 * @property-read User|null $creator
 * @property-read User|null $lastEditor
 */
final class Note extends Model implements HasMedia
{
    use BelongsToHousehold;
    use HasUlids;
    use InteractsWithMedia;
    use SoftDeletes;

    protected $table = 'org_notes';

    /** @var list<string> */
    protected $fillable = [
        'household_id',
        'category_id',
        'created_by',
        'type',
        'title',
        'body',
        'quick_fields',
        'color',
        'labels',
        'is_pinned',
        'is_favorite',
        'is_private',
        'reminder_enabled',
        'reminder_rrule',
        'reminder_time',
        'reminder_next_at',
        'reminder_audience',
        'archived_at',
        'last_edited_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NoteType::class,
            'quick_fields' => 'array',
            'labels' => 'array',
            'is_pinned' => 'boolean',
            'is_favorite' => 'boolean',
            'is_private' => 'boolean',
            'reminder_enabled' => 'boolean',
            'reminder_next_at' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->useDisk('note_media')
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif',
                'video/mp4',
                'video/webm',
                'video/quicktime',
                'application/pdf',
            ]);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('privacy', function (Builder $query): void {
            $userId = auth()->id();

            $query->where(function (Builder $q) use ($userId): void {
                $q->where('is_private', false);

                if ($userId !== null) {
                    $q->orWhere('created_by', $userId);
                }
            });
        });
    }

    /**
     * @return BelongsTo<NoteCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(NoteCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    /**
     * @return HasMany<NoteItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(NoteItem::class, 'note_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<NoteLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(NoteLink::class, 'note_id')->orderBy('sort_order');
    }
}
