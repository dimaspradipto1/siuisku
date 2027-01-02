<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pengajuan_cutis', 'pengajuan_izins'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'atasan_user_id')) {
                    $table->foreignId('atasan_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'atasan_jabatan_label')) {
                    $table->string('atasan_jabatan_label', 180)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'wr2_user_id')) {
                    $table->foreignId('wr2_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'wr2_jabatan_label')) {
                    $table->string('wr2_jabatan_label', 180)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pengajuan_cutis', 'pengajuan_izins'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                foreach (['atasan_user_id', 'wr2_user_id'] as $fk) {
                    if (Schema::hasColumn($tableName, $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                $cols = array_values(array_filter(
                    ['atasan_jabatan_label', 'wr2_jabatan_label'],
                    fn (string $c): bool => Schema::hasColumn($tableName, $c),
                ));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
