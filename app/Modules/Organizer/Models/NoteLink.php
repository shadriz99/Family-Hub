<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Models;

use App\Core\Support\BelongsToHousehold;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $household_id
 * @property string $note_id
 * @property string $url
 * @property string|null $title
 * @property string $kind
 * @property string|null $description
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class NoteLink extends Model
{
    use BelongsToHousehold;
    use HasUlids;

    protected $table = 'org_note_links';

    /** @var list<string> */
    protected $fillable = [
        'household_id',
        'note_id',
        'url',
        'title',
        'kind',
        'description',
        'latitude',
        'longitude',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Note, $this>
     */
    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class, 'note_id');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'google_maps' => 'Google Maps',
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'marketplace' => 'Marketplace',
            'whatsapp' => 'WhatsApp',
            default => 'Web',
        };
    }

    public function domain(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST);

        return is_string($host) && $host !== ''
            ? (string) preg_replace('/^www\./i', '', $host)
            : $this->url;
    }
}
