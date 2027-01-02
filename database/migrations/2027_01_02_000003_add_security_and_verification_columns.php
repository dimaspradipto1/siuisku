<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'must_change_password')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('must_change_password')->default(false)->after('password');
            });
        }

        foreach (['pengajuan_cutis', 'pengajuan_izins', 'payroll_items'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'verification_token')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('verification_token', 64)->nullable()->unique();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['pengajuan_cutis', 'pengajuan_izins', 'payroll_items'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'verification_token')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropUnique([$tableName.'_verification_token_unique']);
                    $table->dropColumn('verification_token');
                });
            }
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'must_change_password')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('must_change_password');
            });
        }
    }
};
