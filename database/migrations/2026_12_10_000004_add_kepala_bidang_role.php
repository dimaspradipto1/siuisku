<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || ! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        $now = now();
        $roleId = DB::table('roles')->where('kode', 'kepala_bidang')->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'kode' => 'kepala_bidang',
                'nama' => 'Kepala Bidang',
                'scope' => 'unit',
                'deskripsi' => 'Kabid pada BAAK, BAUK, Biro III, LPPM, dan LPMI — monitoring & validasi staf pada bidang/unitnya.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permCodes = [
            'dashboard.view',
            'pegawai.view',
            'kehadiran.view',
            'kehadiran.approve',
            'cuti.view',
            'cuti.approve',
            'validasi.view',
            'validasi.approve',
        ];

        $permIds = DB::table('permissions')->whereIn('kode', $permCodes)->pluck('id');
        foreach ($permIds as $permId) {
            $exists = DB::table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permId)
                ->exists();
            if (! $exists) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }
        }
    }

    public function down(): void
    {
        // No-op
    }
};
