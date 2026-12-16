<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pinjaman_pegawais')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && Schema::hasColumn('pinjaman_pegawais', 'status')) {
                DB::statement("ALTER TABLE `pinjaman_pegawais` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'diajukan'");
            }

            Schema::table('pinjaman_pegawais', function (Blueprint $table): void {
                if (! Schema::hasColumn('pinjaman_pegawais', 'dokumen_path')) {
                    $table->string('dokumen_path')->nullable()->after('catatan');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'current_step')) {
                    $table->unsignedTinyInteger('current_step')->default(1)->after('status');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'total_steps')) {
                    $table->unsignedTinyInteger('total_steps')->default(3)->after('current_step');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'catatan_validasi')) {
                    $table->text('catatan_validasi')->nullable()->after('dokumen_path');
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'validated_by')) {
                    $table->foreignId('validated_by')->nullable()->after('catatan_validasi')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('pinjaman_pegawais', 'validated_at')) {
                    $table->timestamp('validated_at')->nullable()->after('validated_by');
                }
            });
        }

        // Seed 3-stage Setting Validasi for Pengajuan Pinjaman (PNJ)
        if (! app()->runningUnitTests() && Schema::hasTable('jenis_validasis') && Schema::hasTable('setting_validasi_steps') && Schema::hasTable('roles')) {
            $now = now();
            $jenisId = DB::table('jenis_validasis')->where('kode', 'PNJ')->value('id');
            if (! $jenisId) {
                $jenisId = DB::table('jenis_validasis')->insertGetId([
                    'kode' => 'PNJ',
                    'nama' => 'Pengajuan Pinjaman Pegawai',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $existingSteps = DB::table('setting_validasi_steps')->where('jenis_validasi_id', $jenisId)->count();
            if ($existingSteps === 0) {
                $roleUnit = DB::table('roles')->where('kode', 'kepala_lembaga')->value('id');
                $roleKeuangan = DB::table('roles')->where('kode', 'keuangan_bauk')->value('id');
                $roleWr2 = DB::table('roles')->where('kode', 'pimpinan_universitas')->value('id');

                $steps = [
                    ['urutan' => 1, 'nama' => 'Verifikasi Atasan Langsung / Kepala Unit', 'role_id' => $roleUnit],
                    ['urutan' => 2, 'nama' => 'Verifikasi Kelayakan Keuangan (BAUK)', 'role_id' => $roleKeuangan],
                    ['urutan' => 3, 'nama' => 'Persetujuan Akhir & Report Wakil Rektor II', 'role_id' => $roleWr2],
                ];

                foreach ($steps as $st) {
                    if ($st['role_id']) {
                        DB::table('setting_validasi_steps')->insert([
                            'jenis_validasi_id' => $jenisId,
                            'urutan' => $st['urutan'],
                            'nama' => $st['nama'],
                            'role_id' => $st['role_id'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pinjaman_pegawais')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && Schema::hasColumn('pinjaman_pegawais', 'status')) {
                DB::statement("ALTER TABLE `pinjaman_pegawais` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'diajukan'");
            }

            Schema::table('pinjaman_pegawais', function (Blueprint $table): void {
                if (Schema::hasColumn('pinjaman_pegawais', 'validated_by')) {
                    $table->dropConstrainedForeignId('validated_by');
                }
                foreach (['validated_at', 'catatan_validasi', 'dokumen_path', 'total_steps', 'current_step'] as $col) {
                    if (Schema::hasColumn('pinjaman_pegawais', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
