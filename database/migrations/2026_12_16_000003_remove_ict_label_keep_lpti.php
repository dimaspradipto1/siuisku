<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('unit_kerjas')) {
            DB::table('unit_kerjas')
                ->where('kode', 'LPTI')
                ->orWhere('nama', 'like', '%LPTI / ICT%')
                ->update([
                    'nama' => 'UPT Teknik Informasi dan Komunikasi (LPTI)',
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('jabatan_strukturals')) {
            DB::table('jabatan_strukturals')
                ->where('kode', 'KLPTI')
                ->orWhere('nama', 'like', '%ICT%')
                ->update([
                    'nama' => 'Kepala LPTI',
                    'singkatan' => 'Ka. LPTI',
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('jenis_jabatan_strukturals')) {
            DB::table('jenis_jabatan_strukturals')
                ->where('kode', 'KLPTI')
                ->orWhere('nama', 'Kepala ICT / LPTI')
                ->update([
                    'nama' => 'Kepala LPTI',
                    'updated_at' => now(),
                ]);

            DB::table('jenis_jabatan_strukturals')
                ->where('kode', 'DPSI')
                ->orWhere('nama', 'like', '%ICT BAUK%')
                ->update([
                    'nama' => 'Divisi Pengembangan Sistem Informasi dan Aplikasi - LPTI',
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('payroll_items') && Schema::hasColumn('payroll_items', 'unit_kerja_nama')) {
            DB::table('payroll_items')
                ->where('unit_kerja_nama', 'like', '%LPTI / ICT%')
                ->update([
                    'unit_kerja_nama' => 'UPT Teknik Informasi dan Komunikasi (LPTI)',
                ]);
        }

        if (Schema::hasTable('presensi_mesins')) {
            if (Schema::hasColumn('presensi_mesins', 'kantor')) {
                DB::table('presensi_mesins')
                    ->where('kantor', 'like', '%LPTI / ICT%')
                    ->update([
                        'kantor' => 'UPT Teknik Informasi dan Komunikasi (LPTI)',
                    ]);
            }
            if (Schema::hasColumn('presensi_mesins', 'jabatan')) {
                DB::table('presensi_mesins')
                    ->where('jabatan', 'like', '%Kepala ICT / LPTI%')
                    ->update([
                        'jabatan' => 'Kepala LPTI',
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Reversible only if needed; no destructive schema changes.
    }
};
