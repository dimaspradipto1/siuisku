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
        $newRoles = [
            [
                'kode' => 'kabid_sdm',
                'nama' => 'Kabid. SDM dan Umum',
                'scope' => 'universitas',
                'deskripsi' => 'Kepala Bidang SDM dan Umum — kelola penuh Data Pegawai se-universitas, Kehadiran, Cuti/Izin (ACC), Validasi Data, Referensi, & Manajemen User.',
                'perms' => [
                    'dashboard.view',
                    'pegawai.view', 'pegawai.create', 'pegawai.update', 'pegawai.delete',
                    'kehadiran.view', 'kehadiran.create', 'kehadiran.update', 'kehadiran.delete', 'kehadiran.approve',
                    'cuti.view', 'cuti.create', 'cuti.update', 'cuti.delete', 'cuti.approve',
                    'validasi.view', 'validasi.approve',
                    'referensi.view', 'referensi.create', 'referensi.update', 'referensi.delete',
                    'users.view', 'users.create', 'users.update',
                ],
            ],
            [
                'kode' => 'operator_sdm',
                'nama' => 'Operator SDM',
                'scope' => 'universitas',
                'deskripsi' => 'Operator SDM — operasional input & pembaruan Data Pegawai, Kehadiran, Cuti/Izin, Referensi, & Manajemen User se-universitas.',
                'perms' => [
                    'dashboard.view',
                    'pegawai.view', 'pegawai.create', 'pegawai.update',
                    'kehadiran.view', 'kehadiran.create', 'kehadiran.update',
                    'cuti.view', 'cuti.create', 'cuti.update',
                    'validasi.view',
                    'referensi.view', 'referensi.create', 'referensi.update',
                    'users.view', 'users.create', 'users.update',
                ],
            ],
            [
                'kode' => 'staff_kepegawaian',
                'nama' => 'Staff Kepegawaian',
                'scope' => 'universitas',
                'deskripsi' => 'Staff Kepegawaian — pengelolaan administrasi Data Pegawai, Kehadiran, Cuti/Izin, & monitoring Validasi Data se-universitas.',
                'perms' => [
                    'dashboard.view',
                    'pegawai.view', 'pegawai.create', 'pegawai.update',
                    'kehadiran.view', 'kehadiran.create', 'kehadiran.update',
                    'cuti.view', 'cuti.create', 'cuti.update',
                    'validasi.view',
                    'referensi.view',
                ],
            ],
        ];

        $permMap = Schema::hasTable('permissions')
            ? DB::table('permissions')->pluck('id', 'kode')->all()
            : [];

        foreach ($newRoles as $item) {
            $roleId = DB::table('roles')->where('kode', $item['kode'])->value('id');
            if (! $roleId) {
                $roleId = DB::table('roles')->insertGetId([
                    'kode' => $item['kode'],
                    'nama' => $item['nama'],
                    'scope' => $item['scope'],
                    'deskripsi' => $item['deskripsi'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (Schema::hasTable('role_permissions')) {
                foreach ($item['perms'] as $kode) {
                    if (! isset($permMap[$kode])) {
                        continue;
                    }
                    $pid = $permMap[$kode];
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
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->whereIn('kode', ['kabid_sdm', 'operator_sdm', 'staff_kepegawaian'])
            ->pluck('id');

        if ($roleIds->isNotEmpty()) {
            if (Schema::hasTable('role_permissions')) {
                DB::table('role_permissions')->whereIn('role_id', $roleIds)->delete();
            }
            DB::table('roles')->whereIn('id', $roleIds)->delete();
        }
    }
};
