<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'digital_signature')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->longText('digital_signature')->nullable()->after('remember_token');
            });
        }

        foreach (['pengajuan_cutis', 'pengajuan_izins'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'alamat_tujuan')) {
                    $table->text('alamat_tujuan')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'no_hp_selama')) {
                    $table->string('no_hp_selama', 30)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'pengganti_pegawai_id')) {
                    $table->foreignId('pengganti_pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'pengganti_jabatan')) {
                    $table->string('pengganti_jabatan', 200)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_pemohon')) {
                    $table->longText('ttd_pemohon')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_pemohon_at')) {
                    $table->timestamp('ttd_pemohon_at')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_atasan')) {
                    $table->longText('ttd_atasan')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_atasan_by')) {
                    $table->foreignId('ttd_atasan_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'ttd_atasan_at')) {
                    $table->timestamp('ttd_atasan_at')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_sdm')) {
                    $table->longText('ttd_sdm')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_sdm_by')) {
                    $table->foreignId('ttd_sdm_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'ttd_sdm_at')) {
                    $table->timestamp('ttd_sdm_at')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_wr2')) {
                    $table->longText('ttd_wr2')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'ttd_wr2_by')) {
                    $table->foreignId('ttd_wr2_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableName, 'ttd_wr2_at')) {
                    $table->timestamp('ttd_wr2_at')->nullable();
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
                foreach (['pengganti_pegawai_id', 'ttd_atasan_by', 'ttd_sdm_by', 'ttd_wr2_by'] as $fk) {
                    if (Schema::hasColumn($tableName, $fk)) {
                        $table->dropConstrainedForeignId($fk);
                    }
                }
                $cols = array_values(array_filter([
                    'alamat_tujuan', 'no_hp_selama', 'pengganti_jabatan',
                    'ttd_pemohon', 'ttd_pemohon_at',
                    'ttd_atasan', 'ttd_atasan_at',
                    'ttd_sdm', 'ttd_sdm_at',
                    'ttd_wr2', 'ttd_wr2_at',
                ], fn (string $c): bool => Schema::hasColumn($tableName, $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'digital_signature')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('digital_signature');
            });
        }
    }
};
