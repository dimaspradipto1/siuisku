<?php

use App\Services\PresensiMesinImportService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('unit_kerjas') && Schema::hasTable('pegawais')) {
            $lptiId = DB::table('unit_kerjas')
                ->where('kode', 'LPTI')
                ->orWhere('nama', 'like', '%LPTI%')
                ->value('id');

            $ropiantoPegawaiId = DB::table('pegawais')
                ->where('nama', 'like', '%Ropianto%')
                ->orderByRaw('CASE WHEN user_id IS NOT NULL THEN 0 ELSE 1 END')
                ->value('id');

            if ($lptiId) {
                // Pastikan Rusdiyanto berada di unit LPTI di bawah Ropianto (tanpa mengubah role-nya)
                $update = ['unit_kerja_id' => (int) $lptiId];
                if ($ropiantoPegawaiId) {
                    $update['atasan_pegawai_id'] = (int) $ropiantoPegawaiId;
                }

                $rusdiUserIds = Schema::hasTable('users')
                    ? DB::table('users')
                        ->where('username', 'rusdi')
                        ->orWhere('name', 'like', '%Rusdiyanto%')
                        ->orWhere('name', 'like', '%Rusdianto%')
                        ->pluck('id')
                        ->all()
                    : [];

                DB::table('pegawais')
                    ->where(function ($q) use ($rusdiUserIds): void {
                        $q->where('nama', 'like', '%Rusdiyanto%')
                            ->orWhere('nama', 'like', '%Rusdianto%');
                        if ($rusdiUserIds !== []) {
                            $q->orWhereIn('user_id', $rusdiUserIds);
                        }
                    })
                    ->update($update);

                if ($rusdiUserIds !== [] && Schema::hasTable('user_roles')) {
                    DB::table('user_roles')
                        ->whereIn('user_id', $rusdiUserIds)
                        ->update(['unit_kerja_id' => (int) $lptiId]);
                }
            }
        }

        // Tautkan ulang semua log presensi mesin dengan pencocokan fonetik (mis. "RUSDIANTO" <-> "Rusdiyanto")
        PresensiMesinImportService::relinkAllExistingLogs();
    }

    public function down(): void
    {
        // Tidak perlu rollback penyesuaian unit & relink presensi
    }
};
