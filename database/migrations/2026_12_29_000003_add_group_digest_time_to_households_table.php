<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('households') && ! Schema::hasColumn('households', 'group_digest_time')) {
            Schema::table('households', function (Blueprint $table): void {
                $table->string('group_digest_time', 8)->nullable()->after('telegram_digest_target');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('households') && Schema::hasColumn('households', 'group_digest_time')) {
            Schema::table('households', function (Blueprint $table): void {
                $table->dropColumn('group_digest_time');
            });
        }
    }
};
