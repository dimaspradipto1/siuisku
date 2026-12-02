<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_cutis') && ! Schema::hasColumn('pengajuan_cutis', 'dokumen_path')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table) {
                $table->string('dokumen_path', 255)->nullable()->after('keperluan');
            });
        }

        if (Schema::hasTable('pengajuan_izins') && ! Schema::hasColumn('pengajuan_izins', 'dokumen_path')) {
            Schema::table('pengajuan_izins', function (Blueprint $table) {
                $table->string('dokumen_path', 255)->nullable()->after('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengajuan_cutis') && Schema::hasColumn('pengajuan_cutis', 'dokumen_path')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table) {
                $table->dropColumn('dokumen_path');
            });
        }

        if (Schema::hasTable('pengajuan_izins') && Schema::hasColumn('pengajuan_izins', 'dokumen_path')) {
            Schema::table('pengajuan_izins', function (Blueprint $table) {
                $table->dropColumn('dokumen_path');
            });
        }
    }
};
