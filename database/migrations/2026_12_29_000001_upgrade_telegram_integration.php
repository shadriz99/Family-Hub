<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('notify_telegram')->default(true)->after('notify_email');
        });

        Schema::table('households', function (Blueprint $table): void {
            $table->string('telegram_group_chat_id', 50)->nullable()->unique()->after('onboarded_at');
            $table->string('telegram_group_title', 150)->nullable()->after('telegram_group_chat_id');
            $table->string('telegram_digest_target', 16)->default('dm')->after('telegram_group_title');
            $table->date('last_group_digest_sent_on')->nullable()->after('telegram_digest_target');
        });

        Schema::table('fin_telegram_links', function (Blueprint $table): void {
            $table->ulid('default_account_id')->nullable()->after('telegram_username');
            $table->string('pending_draft_id', 26)->nullable()->after('pending_draft');
            $table->string('pending_draft_chat_id', 50)->nullable()->after('pending_draft_id');
            $table->timestamp('pending_draft_expires_at')->nullable()->after('pending_draft_chat_id');
            $table->ulid('last_saved_transaction_id')->nullable()->after('pending_draft_expires_at');
            $table->timestamp('last_saved_at')->nullable()->after('last_saved_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('fin_telegram_links', function (Blueprint $table): void {
            $table->dropColumn([
                'default_account_id',
                'pending_draft_id',
                'pending_draft_chat_id',
                'pending_draft_expires_at',
                'last_saved_transaction_id',
                'last_saved_at',
            ]);
        });

        Schema::table('households', function (Blueprint $table): void {
            $table->dropUnique(['telegram_group_chat_id']);
            $table->dropColumn([
                'telegram_group_chat_id',
                'telegram_group_title',
                'telegram_digest_target',
                'last_group_digest_sent_on',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('notify_telegram');
        });
    }
};
