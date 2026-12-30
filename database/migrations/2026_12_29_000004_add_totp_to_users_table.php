<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'two_factor_totp_secret')) {
                    $table->text('two_factor_totp_secret')->nullable()->after('two_factor_recovery_codes');
                }
                if (! Schema::hasColumn('users', 'two_factor_totp_confirmed_at')) {
                    $table->timestamp('two_factor_totp_confirmed_at')->nullable()->after('two_factor_totp_secret');
                }
                if (! Schema::hasColumn('users', 'two_factor_method')) {
                    $table->string('two_factor_method', 16)->default('email')->after('two_factor_totp_confirmed_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = array_values(array_filter(
                    ['two_factor_totp_secret', 'two_factor_totp_confirmed_at', 'two_factor_method'],
                    static fn (string $c): bool => Schema::hasColumn('users', $c)
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
