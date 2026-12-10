<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('presensi_harians')) {
            return;
        }

        Schema::table('presensi_harians', function (Blueprint $table): void {
            if (! Schema::hasColumn('presensi_harians', 'foto_masuk_path')) {
                $table->string('foto_masuk_path')->nullable()->after('kantor');
            }
            if (! Schema::hasColumn('presensi_harians', 'foto_pulang_path')) {
                $table->string('foto_pulang_path')->nullable()->after('foto_masuk_path');
            }
            if (! Schema::hasColumn('presensi_harians', 'rencana_pekerjaan')) {
                $table->text('rencana_pekerjaan')->nullable()->after('foto_pulang_path');
            }
            if (! Schema::hasColumn('presensi_harians', 'realisasi_pekerjaan')) {
                $table->text('realisasi_pekerjaan')->nullable()->after('rencana_pekerjaan');
            }
            if (! Schema::hasColumn('presensi_harians', 'berkas_path')) {
                $table->string('berkas_path')->nullable()->after('realisasi_pekerjaan');
            }
            if (! Schema::hasColumn('presensi_harians', 'lokasi_nama')) {
                $table->string('lokasi_nama', 180)->nullable()->after('berkas_path');
            }
            if (! Schema::hasColumn('presensi_harians', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('lokasi_nama');
            }
            if (! Schema::hasColumn('presensi_harians', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('presensi_harians')) {
            return;
        }

        Schema::table('presensi_harians', function (Blueprint $table): void {
            $cols = [
                'longitude', 'latitude', 'lokasi_nama', 'berkas_path',
                'realisasi_pekerjaan', 'rencana_pekerjaan', 'foto_pulang_path', 'foto_masuk_path',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('presensi_harians', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
