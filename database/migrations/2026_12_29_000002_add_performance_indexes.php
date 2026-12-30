<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fin_transactions')) {
            Schema::table('fin_transactions', function (Blueprint $table): void {
                $table->index(['household_id', 'to_account_id'], 'fin_tx_household_to_account_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fin_transactions')) {
            Schema::table('fin_transactions', function (Blueprint $table): void {
                $table->dropIndex('fin_tx_household_to_account_idx');
            });
        }
    }
};
