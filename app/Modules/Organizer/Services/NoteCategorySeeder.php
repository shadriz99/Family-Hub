<?php

declare(strict_types=1);

namespace App\Modules\Organizer\Services;

use App\Core\Models\Household;
use App\Modules\Organizer\Models\NoteCategory;

final class NoteCategorySeeder
{
    /**
     * @var list<array{name: string, slug: string, icon: string, color: string, sort_order: int}>
     */
    private const DEFAULTS = [
        ['name' => 'Tempat & Wisata', 'slug' => 'tempat-wisata', 'icon' => 'map-pin', 'color' => 'emerald', 'sort_order' => 1],
        ['name' => 'Resep & Kuliner', 'slug' => 'resep-kuliner', 'icon' => 'fire', 'color' => 'amber', 'sort_order' => 2],
        ['name' => 'Info & Dokumen Penting', 'slug' => 'info-dokumen', 'icon' => 'identification', 'color' => 'sky', 'sort_order' => 3],
        ['name' => 'Ide & Wishlist', 'slug' => 'ide-wishlist', 'icon' => 'sparkles', 'color' => 'purple', 'sort_order' => 4],
        ['name' => 'Kesehatan & Anak', 'slug' => 'kesehatan-anak', 'icon' => 'heart', 'color' => 'rose', 'sort_order' => 5],
        ['name' => 'Kontak & Jasa', 'slug' => 'kontak-jasa', 'icon' => 'phone', 'color' => 'indigo', 'sort_order' => 6],
        ['name' => 'Lainnya', 'slug' => 'lainnya', 'icon' => 'folder', 'color' => 'slate', 'sort_order' => 7],
    ];

    public function ensureDefaults(Household $household): void
    {
        if (NoteCategory::query()->where('household_id', $household->id)->exists()) {
            return;
        }

        foreach (self::DEFAULTS as $item) {
            NoteCategory::query()->firstOrCreate(
                [
                    'household_id' => $household->id,
                    'slug' => $item['slug'],
                ],
                [
                    'name' => $item['name'],
                    'icon' => $item['icon'],
                    'color' => $item['color'],
                    'sort_order' => $item['sort_order'],
                ],
            );
        }
    }
}
