<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MergeDuplicatePegawaiCommand extends Command
{
    protected $signature = 'pegawai:remove-duplicate
                            {--remove= : Nama persis atau potongan nama pegawai duplikat yang ingin dihapus (mis. "Ropianto, M.Kom.")}
                            {--keep= : Nama pegawai utama yang dipertahankan (opsional; jika diisi, relasi & NUP yang kosong akan dipindahkan ke sini)}
                            {--dry-run : Hanya tampilkan preview tanpa menghapus data}';

    protected $description = 'Menghapus data pegawai duplikat dari seluruh menu secara aman (opsional memindahkan relasi ke pegawai utama)';

    public function handle(): int
    {
        $removeQuery = trim((string) $this->option('remove'));
        $keepQuery = trim((string) $this->option('keep'));
        $dryRun = (bool) $this->option('dry-run');

        if ($removeQuery === '') {
            $this->error('Parameter --remove wajib diisi. Contoh: php artisan pegawai:remove-duplicate --remove="Ropianto, M.Kom." --keep="Muhammad Ropianto"');

            return self::FAILURE;
        }

        $duplicates = Pegawai::query()
            ->where('nama', $removeQuery)
            ->get();

        if ($duplicates->isEmpty()) {
            $duplicates = Pegawai::query()
                ->where('nama', 'like', "%{$removeQuery}%")
                ->when($keepQuery !== '', fn ($q) => $q->where('nama', 'not like', "%{$keepQuery}%"))
                ->get();
        }

        if ($duplicates->isEmpty()) {
            $this->info("Tidak ditemukan data pegawai dengan nama \"{$removeQuery}\".");

            return self::SUCCESS;
        }

        $keepPegawai = null;
        if ($keepQuery !== '') {
            $keepPegawai = Pegawai::query()
                ->where('nama', 'like', "%{$keepQuery}%")
                ->whereNotIn('id', $duplicates->pluck('id'))
                ->first();

            if (! $keepPegawai) {
                $this->warn("Pegawai utama \"{$keepQuery}\" tidak ditemukan. Data duplikat akan dihapus tanpa pemindahan relasi.");
            }
        }

        foreach ($duplicates as $dup) {
            $this->line(sprintf(
                'Duplikat ditemukan: ID=%d | NUP=%s | Nama=%s | user_id=%s',
                $dup->id,
                $dup->nip ?: '-',
                $dup->nama,
                $dup->user_id ?: 'null'
            ));
        }

        if ($keepPegawai) {
            $this->info(sprintf(
                'Pegawai utama dipertahankan: ID=%d | NUP=%s | Nama=%s | user_id=%s',
                $keepPegawai->id,
                $keepPegawai->nip ?: '-',
                $keepPegawai->nama,
                $keepPegawai->user_id ?: 'null'
            ));
        }

        if ($dryRun) {
            $this->warn('Mode --dry-run aktif. Tidak ada data yang diubah.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($duplicates, $keepPegawai): void {
            $childTables = [
                'presensi_mesins',
                'pengajuan_cutis',
                'pengajuan_izins',
                'pinjaman_pegawais',
                'insentif_panitias',
                'keluarga_pegawais',
                'riwayat_homebases',
                'riwayat_pangkats',
                'riwayat_pendidikan_formals',
                'riwayat_diklats',
                'riwayat_pekerjaans',
                'riwayat_pegawais',
                'riwayat_klasifikasi_sdms',
                'riwayat_jabatan_fungsionals',
                'riwayat_jabatan_strukturals',
                'riwayat_hubungan_kerjas',
                'riwayat_penghargaans',
                'riwayat_pelanggarans',
            ];

            foreach ($duplicates as $dup) {
                if ($keepPegawai) {
                    // Pindahkan NUP jika pegawai utama belum punya NUP
                    if (blank($keepPegawai->nip) && filled($dup->nip)) {
                        $dupNip = $dup->nip;
                        $dup->update(['nip' => null]);
                        $keepPegawai->update(['nip' => $dupNip]);
                    }
                    if (blank($keepPegawai->unit_kerja_id) && filled($dup->unit_kerja_id)) {
                        $keepPegawai->update(['unit_kerja_id' => $dup->unit_kerja_id]);
                    }

                    // Pindahkan relasi aman yang tidak punya unique conflict
                    foreach ($childTables as $table) {
                        if (Schema::hasTable($table) && Schema::hasColumn($table, 'pegawai_id')) {
                            DB::table($table)
                                ->where('pegawai_id', $dup->id)
                                ->update(['pegawai_id' => $keepPegawai->id]);
                        }
                    }

                    // Presensi harian: pindahkan hanya tanggal yang belum ada di pegawai utama
                    if (Schema::hasTable('presensi_harians')) {
                        $existingDates = DB::table('presensi_harians')
                            ->where('pegawai_id', $keepPegawai->id)
                            ->pluck('tanggal')
                            ->all();
                        DB::table('presensi_harians')
                            ->where('pegawai_id', $dup->id)
                            ->when($existingDates !== [], fn ($q) => $q->whereNotIn('tanggal', $existingDates))
                            ->update(['pegawai_id' => $keepPegawai->id]);
                        DB::table('presensi_harians')->where('pegawai_id', $dup->id)->delete();
                    }

                    // Dokumen internal pivot
                    if (Schema::hasTable('dokumen_internal_pegawais')) {
                        $existingDocs = DB::table('dokumen_internal_pegawais')
                            ->where('pegawai_id', $keepPegawai->id)
                            ->pluck('dokumen_internal_id')
                            ->all();
                        DB::table('dokumen_internal_pegawais')
                            ->where('pegawai_id', $dup->id)
                            ->when($existingDocs !== [], fn ($q) => $q->whereNotIn('dokumen_internal_id', $existingDocs))
                            ->update(['pegawai_id' => $keepPegawai->id]);
                        DB::table('dokumen_internal_pegawais')->where('pegawai_id', $dup->id)->delete();
                    }
                }

                // Hapus profil gaji, payroll item, & jatah cuti milik baris duplikat
                foreach (['pegawai_payroll_profiles', 'payroll_items', 'jatah_cutis'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'pegawai_id')) {
                        DB::table($table)->where('pegawai_id', $dup->id)->delete();
                    }
                }

                // Hapus baris pegawai duplikat
                $dup->delete();
            }
        });

        $this->info('Berhasil menghapus '.$duplicates->count().' data pegawai duplikat dari seluruh menu.');

        return self::SUCCESS;
    }
}
