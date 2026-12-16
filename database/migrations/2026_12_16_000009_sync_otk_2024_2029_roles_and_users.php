<?php

use Database\Seeders\JabatanStrukturalSeeder;
use Database\Seeders\JenisJabatanStrukturalSeeder;
use Database\Seeders\Otk2024UserRoleSeeder;
use Database\Seeders\UnitKerjaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan kolom status pinjaman_pegawais mendukung semua status workflow pada MySQL/MariaDB
        if (
            Schema::hasTable('pinjaman_pegawais')
            && Schema::hasColumn('pinjaman_pegawais', 'status')
            && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
        ) {
            DB::statement("ALTER TABLE `pinjaman_pegawais` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'diajukan'");
        }

        // 2. Pastikan role Dosen + 3 role SDM (Kabid. SDM dan Umum, Operator SDM, Staff Kepegawaian) tersedia
        $this->ensureRolesAndPermissions();

        if (app()->runningUnitTests()) {
            return;
        }

        // 3. Sinkronkan Master Unit Kerja, Jenis Jabatan Struktural, dan Jabatan Struktural OTK 2024-2029 (LPTI)
        if (Schema::hasTable('unit_kerjas')) {
            (new UnitKerjaSeeder)->run();
        }
        if (Schema::hasTable('jenis_jabatan_strukturals')) {
            (new JenisJabatanStrukturalSeeder)->run();
        }
        if (Schema::hasTable('jabatan_strukturals')) {
            (new JabatanStrukturalSeeder)->run();
        }

        // 4. Bersihkan sisa label ICT / UPT Teknik Informasi -> Lembaga Pengembangan Teknologi Informasi (LPTI)
        $this->normalizeLptiLabels();

        // 5. Sinkronkan plotting role & unit seluruh user sesuai OTK 2024-2029 (kecuali superadmin, admin, dimas, rusdi)
        (new Otk2024UserRoleSeeder)->run();

        // 6. Backfill pegawais.unit_kerja_id yang masih kosong dari user_roles.unit_kerja_id
        $this->backfillMissingPegawaiUnits();
    }

    private function ensureRolesAndPermissions(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $now = now();
        $rolesToEnsure = [
            [
                'kode' => 'dosen',
                'nama' => 'Dosen',
                'scope' => 'self',
                'deskripsi' => 'Akses mandiri Dosen untuk Biodata, Kehadiran, Cuti/Izin, Payroll, Dokumen, serta menu Tridharma (Homebase, Jabatan Fungsional, Kompetensi, Pendidikan, Penelitian, Pengabdian, Penunjang).',
                'perms' => ['dashboard.view', 'kehadiran.view', 'kehadiran.create', 'cuti.view', 'cuti.create'],
            ],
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

        foreach ($rolesToEnsure as $item) {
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

    private function normalizeLptiLabels(): void
    {
        $lptiName = 'Lembaga Pengembangan Teknologi Informasi (LPTI)';

        if (Schema::hasTable('unit_kerjas')) {
            DB::table('unit_kerjas')
                ->where('kode', 'LPTI')
                ->orWhere('nama', 'like', '%UPT Teknik Informasi%')
                ->orWhere('nama', 'like', '%LPTI / ICT%')
                ->update(['nama' => $lptiName, 'updated_at' => now()]);
        }

        if (Schema::hasTable('jabatan_strukturals')) {
            DB::table('jabatan_strukturals')
                ->where('kode', 'KLPTI')
                ->orWhere('nama', 'like', '%ICT%')
                ->update(['nama' => 'Kepala LPTI', 'singkatan' => 'Ka. LPTI', 'updated_at' => now()]);
        }

        if (Schema::hasTable('jenis_jabatan_strukturals')) {
            DB::table('jenis_jabatan_strukturals')
                ->where('kode', 'KLPTI')
                ->orWhere('nama', 'Kepala ICT / LPTI')
                ->update(['nama' => 'Kepala LPTI', 'updated_at' => now()]);

            DB::table('jenis_jabatan_strukturals')
                ->where('kode', 'DPSI')
                ->orWhere('nama', 'like', '%ICT BAUK%')
                ->update(['nama' => 'Divisi Pengembangan Sistem Informasi dan Aplikasi - LPTI', 'updated_at' => now()]);
        }

        if (Schema::hasTable('payroll_items') && Schema::hasColumn('payroll_items', 'unit_kerja_nama')) {
            DB::table('payroll_items')
                ->where('unit_kerja_nama', 'like', '%UPT Teknik Informasi%')
                ->orWhere('unit_kerja_nama', 'like', '%LPTI / ICT%')
                ->update(['unit_kerja_nama' => $lptiName]);
        }

        if (Schema::hasTable('presensi_mesins')) {
            if (Schema::hasColumn('presensi_mesins', 'kantor')) {
                DB::table('presensi_mesins')
                    ->where('kantor', 'like', '%UPT Teknik Informasi%')
                    ->orWhere('kantor', 'like', '%LPTI / ICT%')
                    ->update(['kantor' => $lptiName]);
            }
            if (Schema::hasColumn('presensi_mesins', 'jabatan')) {
                DB::table('presensi_mesins')
                    ->where('jabatan', 'like', '%Kepala ICT / LPTI%')
                    ->update(['jabatan' => 'Kepala LPTI']);
            }
        }
    }

    private function backfillMissingPegawaiUnits(): void
    {
        if (! Schema::hasTable('pegawais') || ! Schema::hasTable('user_roles')) {
            return;
        }

        $pegawais = DB::table('pegawais')
            ->whereNull('unit_kerja_id')
            ->whereNotNull('user_id')
            ->get(['id', 'user_id']);

        foreach ($pegawais as $peg) {
            $unitId = DB::table('user_roles')
                ->where('user_id', $peg->user_id)
                ->whereNotNull('unit_kerja_id')
                ->orderBy('id')
                ->value('unit_kerja_id');

            if ($unitId) {
                DB::table('pegawais')
                    ->where('id', $peg->id)
                    ->update(['unit_kerja_id' => $unitId, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Idempotent data & master synchronization; no destructive rollback.
    }
};
