<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('jenis_validasis') || ! Schema::hasTable('setting_validasi_steps') || ! Schema::hasTable('roles')) {
            return;
        }

        $now = now();
        $jenisId = DB::table('jenis_validasis')->where('kode', 'C')->value('id');
        if (! $jenisId) {
            $jenisId = DB::table('jenis_validasis')->insertGetId([
                'kode' => 'C',
                'nama' => 'Pengajuan Cuti',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleAtasan = DB::table('roles')->where('kode', 'kepala_lembaga')->value('id');
        $roleSdm = DB::table('roles')->where('kode', 'admin_kepegawaian')->value('id');
        $roleWr2 = DB::table('roles')->where('kode', 'pimpinan_universitas')->value('id');

        if ($roleAtasan && $roleSdm && $roleWr2) {
            DB::table('setting_validasi_steps')->where('jenis_validasi_id', $jenisId)->delete();
            DB::table('setting_validasi_steps')->insert([
                [
                    'jenis_validasi_id' => $jenisId,
                    'urutan' => 1,
                    'nama' => 'Validasi Atasan Langsung / Kepala Unit',
                    'role_id' => $roleAtasan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'jenis_validasi_id' => $jenisId,
                    'urutan' => 2,
                    'nama' => 'Validasi SDM (Kepegawaian)',
                    'role_id' => $roleSdm,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'jenis_validasi_id' => $jenisId,
                    'urutan' => 3,
                    'nama' => 'Validasi Akhir Wakil Rektor II (WR II)',
                    'role_id' => $roleWr2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        // Selaraskan pengajuan cuti yang masih berstatus diajukan ke 3 tahap (Atasan -> SDM -> WR II)
        if (Schema::hasTable('pengajuan_cutis')) {
            DB::table('pengajuan_cutis')
                ->where('status', 'diajukan')
                ->where('total_steps', '<', 3)
                ->update([
                    'total_steps' => 3,
                    'updated_at' => $now,
                ]);
        }
    }

    public function down(): void
    {
        // Tidak menghapus konfigurasi step agar riwayat approval tetap utuh
    }
};
