<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $now = now();
        $roleId = DB::table('roles')->where('kode', 'dosen')->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'kode' => 'dosen',
                'nama' => 'Dosen',
                'scope' => 'self',
                'deskripsi' => 'Akses mandiri Dosen untuk Biodata, Kehadiran, Cuti/Izin, Payroll, Dokumen, serta menu Tridharma (Homebase, Jabatan Fungsional, Kompetensi, Pendidikan, Penelitian, Pengabdian, Penunjang).',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('role_permissions')) {
            $permIds = DB::table('permissions')
                ->whereIn('kode', [
                    'dashboard.view',
                    'kehadiran.view',
                    'kehadiran.create',
                    'cuti.view',
                    'cuti.create',
                ])
                ->pluck('id');

            foreach ($permIds as $pid) {
                $exists = DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $pid)
                    ->exists();

                if (! $exists) {
                    DB::table('role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $pid,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $roleId = DB::table('roles')->where('kode', 'dosen')->value('id');
        if ($roleId && Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->where('role_id', $roleId)->delete();
        }
        if ($roleId) {
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
