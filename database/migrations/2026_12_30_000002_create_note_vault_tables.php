<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('org_note_categories')) {
            Schema::create('org_note_categories', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('household_id')->constrained('households')->cascadeOnDelete();
                $table->string('name', 60);
                $table->string('slug', 80);
                $table->string('icon', 40)->default('folder');
                $table->string('color', 20)->default('emerald');
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['household_id', 'slug']);
                $table->index(['household_id', 'sort_order']);
            });
        }

        if (Schema::hasTable('org_notes')) {
            Schema::table('org_notes', function (Blueprint $table): void {
                if (! Schema::hasColumn('org_notes', 'category_id')) {
                    $table->foreignUlid('category_id')
                        ->nullable()
                        ->after('household_id')
                        ->constrained('org_note_categories')
                        ->nullOnDelete();
                    $table->index(['household_id', 'category_id']);
                }

                if (! Schema::hasColumn('org_notes', 'quick_fields')) {
                    $table->json('quick_fields')->nullable()->after('body');
                }

                if (! Schema::hasColumn('org_notes', 'is_favorite')) {
                    $table->boolean('is_favorite')->default(false)->after('is_pinned');
                }

                if (! Schema::hasColumn('org_notes', 'reminder_enabled')) {
                    $table->boolean('reminder_enabled')->default(false)->after('is_private');
                }

                if (! Schema::hasColumn('org_notes', 'reminder_rrule')) {
                    $table->string('reminder_rrule', 120)->nullable()->after('reminder_enabled');
                }

                if (! Schema::hasColumn('org_notes', 'reminder_time')) {
                    $table->string('reminder_time', 8)->nullable()->after('reminder_rrule');
                }

                if (! Schema::hasColumn('org_notes', 'reminder_next_at')) {
                    $table->timestamp('reminder_next_at')->nullable()->after('reminder_time');
                    $table->index(['reminder_enabled', 'reminder_next_at']);
                }

                if (! Schema::hasColumn('org_notes', 'reminder_audience')) {
                    $table->string('reminder_audience', 20)->default('household')->after('reminder_next_at');
                }
            });
        }

        if (! Schema::hasTable('org_note_links')) {
            Schema::create('org_note_links', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->foreignUlid('household_id')->constrained('households')->cascadeOnDelete();
                $table->foreignUlid('note_id')->constrained('org_notes')->cascadeOnDelete();
                $table->text('url');
                $table->string('title', 200)->nullable();
                $table->string('kind', 30)->default('web');
                $table->string('description', 500)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['household_id', 'note_id']);
                $table->index(['household_id', 'kind']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('org_note_links');

        if (Schema::hasTable('org_notes')) {
            Schema::table('org_notes', function (Blueprint $table): void {
                if (Schema::hasColumn('org_notes', 'reminder_enabled') && Schema::hasColumn('org_notes', 'reminder_next_at')) {
                    $table->dropIndex(['reminder_enabled', 'reminder_next_at']);
                }
                if (Schema::hasColumn('org_notes', 'category_id')) {
                    $table->dropIndex(['household_id', 'category_id']);
                    $table->dropConstrainedForeignId('category_id');
                }

                foreach (['quick_fields', 'is_favorite', 'reminder_enabled', 'reminder_rrule', 'reminder_time', 'reminder_next_at', 'reminder_audience'] as $col) {
                    if (Schema::hasColumn('org_notes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('org_note_categories');
    }
};
