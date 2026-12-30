<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('households') && ! Schema::hasColumn('households', 'calendar_feed_token')) {
            Schema::table('households', function (Blueprint $table): void {
                $table->string('calendar_feed_token', 64)->nullable()->unique()->after('last_group_digest_sent_on');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('households') && Schema::hasColumn('households', 'calendar_feed_token')) {
            Schema::table('households', function (Blueprint $table): void {
                $table->dropUnique(['calendar_feed_token']);
                $table->dropColumn('calendar_feed_token');
            });
        }
    }
};
