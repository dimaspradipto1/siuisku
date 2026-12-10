<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_cutis')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table): void {
                if (! Schema::hasColumn('pengajuan_cutis', 'current_step')) {
                    $table->unsignedTinyInteger('current_step')->default(1)->after('status');
                }
                if (! Schema::hasColumn('pengajuan_cutis', 'total_steps')) {
                    $table->unsignedTinyInteger('total_steps')->default(1)->after('current_step');
                }
            });
        }

        if (Schema::hasTable('pengajuan_izins')) {
            Schema::table('pengajuan_izins', function (Blueprint $table): void {
                if (! Schema::hasColumn('pengajuan_izins', 'current_step')) {
                    $table->unsignedTinyInteger('current_step')->default(1)->after('status');
                }
                if (! Schema::hasColumn('pengajuan_izins', 'total_steps')) {
                    $table->unsignedTinyInteger('total_steps')->default(1)->after('current_step');
                }
            });
        }

        if (! Schema::hasTable('pengajuan_approval_logs')) {
            Schema::create('pengajuan_approval_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('approvable_type');
                $table->unsignedBigInteger('approvable_id');
                $table->unsignedTinyInteger('step_order')->default(1);
                $table->string('step_name', 150);
                $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
                $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 30);
                $table->text('catatan')->nullable();
                $table->timestamp('acted_at');
                $table->timestamps();

                $table->index(['approvable_type', 'approvable_id'], 'idx_pengajuan_approval_morph');
            });
        }

        // Seed dedicated Payroll permissions & Keuangan/BAUK role safely
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_permissions')) {
            $now = now();
            $payrollPerms = [
                ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'kode' => 'payroll.view', 'nama' => 'Lihat Payroll & Slip Gaji', 'aksi' => 'view'],
                ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'kode' => 'payroll.process', 'nama' => 'Proses & Hitung Payroll', 'aksi' => 'process'],
                ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'kode' => 'payroll.approve', 'nama' => 'Finalisasi & Kunci Payroll', 'aksi' => 'approve'],
            ];

            $permIds = [];
            foreach ($payrollPerms as $perm) {
                $existingId = DB::table('permissions')->where('kode', $perm['kode'])->value('id');
                if ($existingId) {
                    $permIds[$perm['kode']] = $existingId;
                } else {
                    $permIds[$perm['kode']] = DB::table('permissions')->insertGetId([
                        'modul_kode' => $perm['modul_kode'],
                        'menu' => $perm['menu'],
                        'kode' => $perm['kode'],
                        'nama' => $perm['nama'],
                        'aksi' => $perm['aksi'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $keuanganRoleId = DB::table('roles')->where('kode', 'keuangan_bauk')->value('id');
            if (! $keuanganRoleId) {
                $keuanganRoleId = DB::table('roles')->insertGetId([
                    'kode' => 'keuangan_bauk',
                    'nama' => 'Keuangan / BAUK',
                    'scope' => 'universitas',
                    'deskripsi' => 'Mengelola referensi payroll, profil gaji, pinjaman, proses hitung gaji, dan cetak slip gaji.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $grantMap = [
                'super_admin' => array_values($permIds),
                'admin_kepegawaian' => array_values($permIds),
                'keuangan_bauk' => array_filter([
                    DB::table('permissions')->where('kode', 'dashboard.view')->value('id'),
                    DB::table('permissions')->where('kode', 'pegawai.view')->value('id'),
                    ...array_values($permIds),
                ]),
            ];

            foreach ($grantMap as $roleKode => $ids) {
                $roleId = DB::table('roles')->where('kode', $roleKode)->value('id');
                if (! $roleId) {
                    continue;
                }
                foreach ($ids as $pid) {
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
        Schema::dropIfExists('pengajuan_approval_logs');

        if (Schema::hasTable('pengajuan_cutis')) {
            Schema::table('pengajuan_cutis', function (Blueprint $table): void {
                foreach (['total_steps', 'current_step'] as $col) {
                    if (Schema::hasColumn('pengajuan_cutis', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('pengajuan_izins')) {
            Schema::table('pengajuan_izins', function (Blueprint $table): void {
                foreach (['total_steps', 'current_step'] as $col) {
                    if (Schema::hasColumn('pengajuan_izins', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
