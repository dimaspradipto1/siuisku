<?php

namespace App\Console\Commands;

use App\Models\Pegawai;
use App\Models\User;
use App\Services\AcademicTitleFormatterService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MergeDuplicatePegawaiCommand extends Command
{
    protected $signature = 'pegawai:remove-duplicate
                            {--all : Deteksi dan hapus semua data pegawai duplikat secara otomatis}
                            {--format-titles : Rapikan penulisan gelar depan/belakang seluruh pegawai & user sesuai EYD V / Kemendikbudristek}
                            {--remove= : Nama persis atau potongan nama pegawai duplikat yang ingin dihapus (mis. "Ropianto, M.Kom.")}
                            {--keep= : Nama pegawai utama yang dipertahankan (opsional; relasi & NUP kosong akan dipindahkan ke sini)}
                            {--dry-run : Hanya tampilkan preview tanpa mengubah database}';

    protected $description = 'Menghapus data pegawai duplikat secara aman dan merapikan penulisan gelar akademik sesuai EYD V / Kemendikbudristek';

    public function handle(AcademicTitleFormatterService $formatter): int
    {
        $runAll = (bool) $this->option('all');
        $formatTitles = (bool) $this->option('format-titles');
        $removeQuery = trim((string) $this->option('remove'));
        $keepQuery = trim((string) $this->option('keep'));
        $dryRun = (bool) $this->option('dry-run');

        if (! $runAll && ! $formatTitles && $removeQuery === '') {
            $this->error('Gunakan --all, --format-titles, atau --remove="Nama Duplikat".');

            return self::FAILURE;
        }

        if ($removeQuery !== '') {
            $this->handleTargetedRemove($removeQuery, $keepQuery, $dryRun);
        }

        if ($runAll) {
            $this->handleAutoDeduplicate($formatter, $dryRun);
        }

        if ($formatTitles) {
            $this->handleFormatTitles($formatter, $dryRun);
        }

        return self::SUCCESS;
    }

    private function handleTargetedRemove(string $removeQuery, string $keepQuery, bool $dryRun): void
    {
        $duplicates = Pegawai::query()->where('nama', $removeQuery)->get();

        if ($duplicates->isEmpty()) {
            $duplicates = Pegawai::query()
                ->where('nama', 'like', "%{$removeQuery}%")
                ->when($keepQuery !== '', fn ($q) => $q->where('nama', 'not like', "%{$keepQuery}%"))
                ->get();
        }

        if ($duplicates->isEmpty()) {
            $this->info("Tidak ditemukan data pegawai dengan nama \"{$removeQuery}\".");

            return;
        }

        $keepPegawai = null;
        if ($keepQuery !== '') {
            $keepPegawai = Pegawai::query()
                ->where('nama', 'like', "%{$keepQuery}%")
                ->whereNotIn('id', $duplicates->pluck('id'))
                ->first();
        }

        foreach ($duplicates as $dup) {
            $this->line(sprintf(
                'Duplikat target: ID=%d | NUP=%s | Nama=%s | user_id=%s',
                $dup->id,
                $dup->nip ?: '-',
                $dup->nama,
                $dup->user_id ?: 'null'
            ));
        }

        if ($keepPegawai) {
            $this->info(sprintf(
                'Dipertahankan: ID=%d | NUP=%s | Nama=%s | user_id=%s',
                $keepPegawai->id,
                $keepPegawai->nip ?: '-',
                $keepPegawai->nama,
                $keepPegawai->user_id ?: 'null'
            ));
        }

        if ($dryRun) {
            $this->warn('[DRY-RUN] Tidak ada data yang dihapus.');

            return;
        }

        DB::transaction(function () use ($duplicates, $keepPegawai): void {
            foreach ($duplicates as $dup) {
                $this->mergeAndDeleteDuplicate($dup, $keepPegawai);
            }
        });

        $this->info('Berhasil menghapus '.$duplicates->count().' data pegawai duplikat target.');
    }

    private function handleAutoDeduplicate(AcademicTitleFormatterService $formatter, bool $dryRun): void
    {
        $all = Pegawai::query()->orderBy('id')->get();
        $groups = $all->groupBy(fn (Pegawai $p): string => $formatter->duplicateKey((string) $p->nama));

        $mergedGroups = 0;
        $deletedCount = 0;

        foreach ($groups as $key => $members) {
            if ($key === '' || $members->count() < 2) {
                continue;
            }

            /** @var Collection<int, Pegawai> $sorted */
            $sorted = $members->sortByDesc(function (Pegawai $p): int {
                $score = 0;
                if ($p->user_id !== null) {
                    $score += 1000;
                }
                if (filled($p->nip)) {
                    $score += 500;
                }
                if (filled($p->unit_kerja_id)) {
                    $score += 200;
                }
                if (filled($p->email_perguruan_tinggi)) {
                    $score += 100;
                }
                if (filled($p->gelar_depan) || filled($p->gelar_belakang)) {
                    $score += 50;
                }
                $score += min(40, mb_strlen((string) $p->nama));

                return $score;
            })->values();

            /** @var Pegawai $primary */
            $primary = $sorted->first();
            $dups = $sorted->slice(1)->values();

            $mergedGroups++;
            $this->info(sprintf(
                '[Grup "%s"] Pertahankan ID=%d (%s | NUP=%s)',
                $key,
                $primary->id,
                $primary->nama,
                $primary->nip ?: '-'
            ));

            foreach ($dups as $dup) {
                $this->line(sprintf(
                    '  -> Hapus duplikat ID=%d (%s | NUP=%s)',
                    $dup->id,
                    $dup->nama,
                    $dup->nip ?: '-'
                ));
                $deletedCount++;
            }

            if (! $dryRun) {
                DB::transaction(function () use ($dups, $primary): void {
                    foreach ($dups as $dup) {
                        $this->mergeAndDeleteDuplicate($dup, $primary);
                    }
                });
            }
        }

        if ($deletedCount === 0) {
            $this->info('Tidak ditemukan pegawai duplikat berdasarkan nama.');
        } elseif ($dryRun) {
            $this->warn("[DRY-RUN] Ditemukan {$deletedCount} duplikat pada {$mergedGroups} grup.");
        } else {
            $this->info("Selesai: {$deletedCount} data pegawai duplikat pada {$mergedGroups} grup berhasil digabung & dihapus.");
        }
    }

    private function handleFormatTitles(AcademicTitleFormatterService $formatter, bool $dryRun): void
    {
        $pegawaiUpdated = 0;
        $userUpdated = 0;

        foreach (Pegawai::query()->orderBy('id')->get() as $pegawai) {
            $newNama = $formatter->formatFullName((string) $pegawai->nama);
            $newGd = $formatter->formatGelarDepan($pegawai->gelar_depan);
            $newGb = $formatter->formatGelarBelakang($pegawai->gelar_belakang);

            if ($newNama !== (string) $pegawai->nama || $newGd !== $pegawai->gelar_depan || $newGb !== $pegawai->gelar_belakang) {
                $pegawaiUpdated++;
                if ($dryRun) {
                    $this->line(sprintf(
                        'Pegawai #%d: [%s | %s | %s] => [%s | %s | %s]',
                        $pegawai->id,
                        $pegawai->gelar_depan ?: '-',
                        $pegawai->nama,
                        $pegawai->gelar_belakang ?: '-',
                        $newGd ?: '-',
                        $newNama,
                        $newGb ?: '-'
                    ));
                } else {
                    $pegawai->update([
                        'nama' => $newNama,
                        'gelar_depan' => $newGd,
                        'gelar_belakang' => $newGb,
                    ]);
                }
            }
        }

        foreach (User::query()->orderBy('id')->get() as $user) {
            $newName = $formatter->formatFullName((string) $user->name);
            if ($newName !== '' && $newName !== (string) $user->name) {
                $userUpdated++;
                if ($dryRun) {
                    $this->line(sprintf('User #%d: %s => %s', $user->id, $user->name, $newName));
                } else {
                    $user->update(['name' => $newName]);
                }
            }
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Normalisasi gelar akademik EYD V: {$pegawaiUpdated} pegawai & {$userUpdated} akun user diperbarui.");
    }

    private function mergeAndDeleteDuplicate(Pegawai $dup, ?Pegawai $keepPegawai): void
    {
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

        if ($keepPegawai) {
            $keepPegawai->refresh();

            // Pindahkan atribut penting jika kosong di pegawai utama
            if (blank($keepPegawai->nip) && filled($dup->nip)) {
                $dupNip = $dup->nip;
                $dup->update(['nip' => null]);
                $keepPegawai->update(['nip' => $dupNip]);
            }
            if (blank($keepPegawai->nidn) && filled($dup->nidn)) {
                $keepPegawai->update(['nidn' => $dup->nidn]);
            }
            if (blank($keepPegawai->user_id) && filled($dup->user_id)) {
                $dupUserId = $dup->user_id;
                $dup->update(['user_id' => null]);
                $keepPegawai->update(['user_id' => $dupUserId]);
            }
            if (blank($keepPegawai->unit_kerja_id) && filled($dup->unit_kerja_id)) {
                $keepPegawai->update(['unit_kerja_id' => $dup->unit_kerja_id]);
            }
            if (blank($keepPegawai->email_perguruan_tinggi) && filled($dup->email_perguruan_tinggi)) {
                $keepPegawai->update(['email_perguruan_tinggi' => $dup->email_perguruan_tinggi]);
            }
            if (blank($keepPegawai->gelar_depan) && filled($dup->gelar_depan)) {
                $keepPegawai->update(['gelar_depan' => $dup->gelar_depan]);
            }
            if (blank($keepPegawai->gelar_belakang) && filled($dup->gelar_belakang)) {
                $keepPegawai->update(['gelar_belakang' => $dup->gelar_belakang]);
            }

            foreach ($childTables as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'pegawai_id')) {
                    DB::table($table)
                        ->where('pegawai_id', $dup->id)
                        ->update(['pegawai_id' => $keepPegawai->id]);
                }
            }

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

        foreach (['pegawai_payroll_profiles', 'payroll_items', 'jatah_cutis'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'pegawai_id')) {
                DB::table($table)->where('pegawai_id', $dup->id)->delete();
            }
        }

        $dup->delete();
    }
}
