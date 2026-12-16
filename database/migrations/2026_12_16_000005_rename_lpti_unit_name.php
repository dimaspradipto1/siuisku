<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $newName = 'Lembaga Pengembangan Teknologi Informasi (LPTI)';

        if (Schema::hasTable('unit_kerjas')) {
            DB::table('unit_kerjas')
                ->where('kode', 'LPTI')
                ->orWhere('nama', 'like', '%UPT Teknik Informasi%')
                ->update([
                    'nama' => $newName,
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('payroll_items') && Schema::hasColumn('payroll_items', 'unit_kerja_nama')) {
            DB::table('payroll_items')
                ->where('unit_kerja_nama', 'like', '%UPT Teknik Informasi%')
                ->update([
                    'unit_kerja_nama' => $newName,
                ]);
        }

        if (Schema::hasTable('presensi_mesins') && Schema::hasColumn('presensi_mesins', 'kantor')) {
            DB::table('presensi_mesins')
                ->where('kantor', 'like', '%UPT Teknik Informasi%')
                ->update([
                    'kantor' => $newName,
                ]);
        }
    }

    public function down(): void
    {
        // Data update only; no destructive rollback.
    }
};
