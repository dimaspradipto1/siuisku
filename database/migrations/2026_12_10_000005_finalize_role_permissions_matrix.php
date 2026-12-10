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

        $permMap = DB::table('permissions')->pluck('id', 'kode');

        $matrix = [
            'super_admin' => $permMap->values()->all(),
            // SDM / Admin Kepegawaian: pusat seluruh data pegawai, kehadiran, cuti, validasi, referensi, users (tanpa Payroll & Pengaturan sistem)
            'admin_kepegawaian' => $permMap->only([
                'dashboard.view',
                'pegawai.view', 'pegawai.create', 'pegawai.update', 'pegawai.delete',
                'kehadiran.view', 'kehadiran.create', 'kehadiran.update', 'kehadiran.delete', 'kehadiran.approve',
                'cuti.view', 'cuti.create', 'cuti.update', 'cuti.delete', 'cuti.approve',
                'validasi.view', 'validasi.approve',
                'referensi.view', 'referensi.create', 'referensi.update', 'referensi.delete',
                'users.view', 'users.create', 'users.update',
            ])->values()->all(),
            // Keuangan: khusus Payroll & Slip Gaji + lihat Data Pegawai
            'keuangan_bauk' => $permMap->only([
                'dashboard.view',
                'pegawai.view',
                'payroll.view', 'payroll.process', 'payroll.approve',
            ])->values()->all(),
            // Pimpinan (Universitas, Fakultas, Lembaga/Biro, Bidang, Prodi): monitoring & approval sesuai scope masing-masing
            'pimpinan_universitas' => $permMap->only([
                'dashboard.view', 'pegawai.view',
                'kehadiran.view', 'kehadiran.approve',
                'cuti.view', 'cuti.approve',
                'validasi.view', 'validasi.approve',
            ])->values()->all(),
            'pimpinan_fakultas' => $permMap->only([
                'dashboard.view', 'pegawai.view',
                'kehadiran.view', 'kehadiran.approve',
                'cuti.view', 'cuti.approve',
                'validasi.view', 'validasi.approve',
            ])->values()->all(),
            'kepala_lembaga' => $permMap->only([
                'dashboard.view', 'pegawai.view',
                'kehadiran.view', 'kehadiran.approve',
                'cuti.view', 'cuti.approve',
                'validasi.view', 'validasi.approve',
            ])->values()->all(),
            'kepala_bidang' => $permMap->only([
                'dashboard.view', 'pegawai.view',
                'kehadiran.view', 'kehadiran.approve',
                'cuti.view', 'cuti.approve',
                'validasi.view', 'validasi.approve',
            ])->values()->all(),
            'pimpinan_prodi' => $permMap->only([
                'dashboard.view', 'pegawai.view',
                'kehadiran.view', 'kehadiran.approve',
                'cuti.view', 'cuti.approve',
                'validasi.view', 'validasi.approve',
            ])->values()->all(),
            // Staff: Portal Pegawai (ESS)
            'staff' => $permMap->only([
                'dashboard.view',
                'kehadiran.view', 'kehadiran.create',
                'cuti.view', 'cuti.create',
            ])->values()->all(),
        ];

        foreach ($matrix as $roleKode => $permIds) {
            $roleId = DB::table('roles')->where('kode', $roleKode)->value('id');
            if (! $roleId) {
                continue;
            }
            DB::table('role_permissions')->where('role_id', $roleId)->delete();
            foreach (array_unique(array_filter($permIds)) as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $pid,
                ]);
            }
        }
    }

    public function down(): void
    {
        // No-op
    }
};
