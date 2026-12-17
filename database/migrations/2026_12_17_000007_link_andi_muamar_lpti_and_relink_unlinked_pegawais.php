<?php

use App\Http\Controllers\PortalPegawaiController;
use App\Services\PresensiMesinImportService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pegawais') && Schema::hasTable('users')) {
            // 1. Tautkan otomatis pegawais yang masih user_id = NULL ke users berdasarkan nama fonetik
            //    (mis. "Andi Muamar" <-> "Andi Muammar, S.Kom, M.Ti", "Rusdianto" <-> "Rusdiyanto")
            $users = DB::table('users')->select(['id', 'name', 'username'])->get();
            $usersByPhonetic = [];
            foreach ($users as $u) {
                $clean = PortalPegawaiController::cleanPersonName((string) $u->name);
                $phonetic = PresensiMesinImportService::phoneticName($clean);
                if (mb_strlen($phonetic) >= 5) {
                    $usersByPhonetic[$phonetic] ??= (int) $u->id;
                }
            }

            $unlinkedPegawais = DB::table('pegawais')->whereNull('user_id')->select(['id', 'nama'])->get();
            foreach ($unlinkedPegawais as $p) {
                $clean = PortalPegawaiController::cleanPersonName((string) $p->nama);
                $phonetic = PresensiMesinImportService::phoneticName($clean);
                if ($phonetic !== '' && isset($usersByPhonetic[$phonetic])) {
                    DB::table('pegawais')
                        ->where('id', $p->id)
                        ->update(['user_id' => $usersByPhonetic[$phonetic]]);
                }
            }

            // 2. Pastikan Andi Muamar / Andi Muammar berada di unit LPTI di bawah Ropianto
            if (Schema::hasTable('unit_kerjas')) {
                $lptiId = DB::table('unit_kerjas')
                    ->where('kode', 'LPTI')
                    ->orWhere('nama', 'like', '%LPTI%')
                    ->value('id');

                $ropiantoPegawaiId = DB::table('pegawais')
                    ->where('nama', 'like', '%Ropianto%')
                    ->orderByRaw('CASE WHEN user_id IS NOT NULL THEN 0 ELSE 1 END')
                    ->value('id');

                if ($lptiId) {
                    $muamarUserIds = DB::table('users')
                        ->where('username', 'like', '%muamar%')
                        ->orWhere('name', 'like', '%Muamar%')
                        ->orWhere('name', 'like', '%Muammar%')
                        ->pluck('id')
                        ->all();

                    $update = ['unit_kerja_id' => (int) $lptiId];
                    if ($ropiantoPegawaiId) {
                        $update['atasan_pegawai_id'] = (int) $ropiantoPegawaiId;
                    }

                    DB::table('pegawais')
                        ->where(function ($q) use ($muamarUserIds): void {
                            $q->where('nama', 'like', '%Muamar%')
                                ->orWhere('nama', 'like', '%Muammar%');
                            if ($muamarUserIds !== []) {
                                $q->orWhereIn('user_id', $muamarUserIds);
                            }
                        })
                        ->update($update);

                    if ($muamarUserIds !== [] && Schema::hasTable('user_roles')) {
                        DB::table('user_roles')
                            ->whereIn('user_id', $muamarUserIds)
                            ->update(['unit_kerja_id' => (int) $lptiId]);
                    }
                }
            }
        }

        // 3. Tautkan ulang seluruh log presensi_mesins agar semua nama varian ikut terbaca
        PresensiMesinImportService::relinkAllExistingLogs();
    }

    public function down(): void
    {
        // Tidak perlu rollback penautan otomatis
    }
};
