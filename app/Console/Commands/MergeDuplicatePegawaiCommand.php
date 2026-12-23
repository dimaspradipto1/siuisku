<?php

namespace App\Console\Commands;

use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AcademicTitleFormatterService;
use App\Services\PayrollCalculationService;
use App\Services\PresensiMesinImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MergeDuplicatePegawaiCommand extends Command
{
    protected $signature = 'pegawai:remove-duplicate
                            {--all : Deteksi dan hapus semua data pegawai duplikat secara otomatis}
                            {--format-titles : Rapikan penulisan gelar depan/belakang seluruh pegawai & user sesuai EYD V / Kemendikbudristek}
                            {--sync-users : Sinkronkan 1:1 antara Data User dan Data Pegawai (password default: password)}
                            {--remove= : Nama persis atau potongan nama pegawai duplikat yang ingin dihapus (mis. "Ropianto, M.Kom.")}
                            {--keep= : Nama pegawai utama yang dipertahankan (opsional; relasi & NUP kosong akan dipindahkan ke sini)}
                            {--dry-run : Hanya tampilkan preview tanpa mengubah database}';

    protected $description = 'Menghapus duplikat pegawai, merapikan gelar akademik EYD V, dan menyinkronkan 1:1 Data User <-> Data Pegawai';

    public function handle(AcademicTitleFormatterService $formatter): int
    {
        $runAll = (bool) $this->option('all');
        $formatTitles = (bool) $this->option('format-titles');
        $syncUsers = (bool) $this->option('sync-users');
        $removeQuery = trim((string) $this->option('remove'));
        $keepQuery = trim((string) $this->option('keep'));
        $dryRun = (bool) $this->option('dry-run');

        if (! $runAll && ! $formatTitles && ! $syncUsers && $removeQuery === '') {
            $this->error('Gunakan --all, --format-titles, --sync-users, atau --remove="Nama Duplikat".');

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

        if ($syncUsers) {
            $this->handleSyncUsers($formatter, $dryRun);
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

    private function handleSyncUsers(AcademicTitleFormatterService $formatter, bool $dryRun): void
    {
        $systemUsernames = ['superadmin', 'admin'];
        $linkedCount = 0;
        $createdUsers = 0;
        $createdPegawais = 0;

        $unlinkedUsers = User::query()
            ->whereDoesntHave('pegawai')
            ->whereNotIn('username', $systemUsernames)
            ->orderBy('id')
            ->get();

        $unlinkedPegawais = Pegawai::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        // 1. Tautkan user non-sistem yang sudah ada ke baris pegawai yang cocok
        foreach ($unlinkedUsers as $user) {
            $matched = $this->findMatchingUnlinkedPegawai($user, $unlinkedPegawais, $formatter);
            if (! $matched) {
                continue;
            }

            $linkedCount++;
            $this->line(sprintf('Link User #%d (%s) <-> Pegawai #%d (%s)', $user->id, $user->username, $matched->id, $matched->nama));

            if (! $dryRun) {
                $updates = ['user_id' => $user->id];
                if (blank($matched->email_perguruan_tinggi) && filled($user->email)) {
                    $updates['email_perguruan_tinggi'] = $user->email;
                }
                $matched->update($updates);
            }

            $unlinkedPegawais->forget($matched->id);
        }

        $simpegModul = Schema::hasTable('moduls') ? Modul::where('kode', 'simpeg')->first() : null;
        $staffRole = Schema::hasTable('roles') ? Role::where('kode', 'staff')->first() : null;

        // 2. Buat akun user otomatis (password: password) bagi pegawai yang belum punya user
        foreach ($unlinkedPegawais as $pegawai) {
            $baseName = $formatter->duplicateKey((string) $pegawai->nama);
            $rawUsername = filled($pegawai->email_perguruan_tinggi) && str_contains((string) $pegawai->email_perguruan_tinggi, '@')
                ? Str::before((string) $pegawai->email_perguruan_tinggi, '@')
                : Str::slug($baseName ?: 'pegawai_'.$pegawai->id, '_');
            $rawUsername = preg_replace('/[^a-z0-9_]/', '', strtolower($rawUsername)) ?: ('pegawai_'.$pegawai->id);

            $username = $this->uniqueUsername($rawUsername);
            $email = filled($pegawai->email_perguruan_tinggi) && ! User::where('email', $pegawai->email_perguruan_tinggi)->exists()
                ? (string) $pegawai->email_perguruan_tinggi
                : $this->uniqueEmail($username);

            $displayName = $formatter->formatFullName(
                trim(implode(' ', array_filter([$pegawai->gelar_depan, $pegawai->nama])))
                .($pegawai->gelar_belakang ? ', '.$pegawai->gelar_belakang : '')
            ) ?: (string) $pegawai->nama;

            $createdUsers++;
            $this->line(sprintf('Buat User baru: %s (%s) -> Pegawai #%d (%s)', $username, $email, $pegawai->id, $displayName));

            if (! $dryRun) {
                $newUser = User::create([
                    'name' => $displayName,
                    'username' => $username,
                    'email' => $email,
                    'roles' => 'staff',
                    'password' => 'password',
                ]);

                if ($simpegModul && $staffRole && Schema::hasTable('user_roles')) {
                    UserRole::firstOrCreate(
                        [
                            'user_id' => $newUser->id,
                            'modul_id' => $simpegModul->id,
                            'role_id' => $staffRole->id,
                        ],
                        [
                            'unit_kerja_id' => $pegawai->unit_kerja_id,
                        ]
                    );
                }

                if ($simpegModul && Schema::hasTable('user_moduls')) {
                    $newUser->moduls()->syncWithoutDetaching([$simpegModul->id]);
                }

                $pegawai->update([
                    'user_id' => $newUser->id,
                    'email_perguruan_tinggi' => $pegawai->email_perguruan_tinggi ?: $email,
                ]);
            }
        }

        // 3. Buat baris pegawai bagi user non-sistem yang belum ada di tabel pegawais
        $stillUnlinkedUsers = User::query()
            ->whereDoesntHave('pegawai')
            ->whereNotIn('username', $systemUsernames)
            ->orderBy('id')
            ->get();

        foreach ($stillUnlinkedUsers as $user) {
            if ($dryRun && $this->findMatchingUnlinkedPegawai($user, Pegawai::whereNull('user_id')->get()->keyBy('id'), $formatter) !== null) {
                continue;
            }

            $createdPegawais++;
            $unitId = Schema::hasTable('user_roles')
                ? $user->userRoles()->whereNotNull('unit_kerja_id')->value('unit_kerja_id')
                : null;
            $cleanName = $formatter->formatFullName((string) $user->name);
            $this->line(sprintf('Buat Pegawai baru untuk User #%d (%s | %s)', $user->id, $user->username, $cleanName));

            if (! $dryRun) {
                Pegawai::create([
                    'user_id' => $user->id,
                    'nama' => $cleanName,
                    'email_perguruan_tinggi' => $user->email,
                    'unit_kerja_id' => $unitId,
                ]);
            }
        }

        // 4. Sinkronkan profil gaji pegawai untuk pegawai baru
        $syncedProfiles = 0;
        if (! $dryRun && Schema::hasTable('pegawai_payroll_profiles')) {
            $syncedProfiles = app(PayrollCalculationService::class)->syncMissingProfiles();
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Sinkronisasi User <-> Pegawai selesai: {$linkedCount} ditautkan, {$createdUsers} akun user baru dibuat (password: password), {$createdPegawais} data pegawai baru dibuat, {$syncedProfiles} profil gaji disinkronkan.");
    }

    /**
     * @param  Collection<int, Pegawai>  $candidates
     */
    private function findMatchingUnlinkedPegawai(User $user, Collection $candidates, AcademicTitleFormatterService $formatter): ?Pegawai
    {
        if ($candidates->isEmpty()) {
            return null;
        }

        $userEmail = strtolower(trim((string) $user->email));
        $userKey = $formatter->duplicateKey((string) $user->name);
        $userCompact = str_replace(' ', '', $userKey);
        $usernameCompact = preg_replace('/[^a-z0-9]/', '', strtolower((string) $user->username)) ?? '';
        $userPhonetic = PresensiMesinImportService::phoneticName($userKey);

        // 1. Exact email
        if ($userEmail !== '') {
            $byEmail = $candidates->first(fn (Pegawai $p) => strtolower(trim((string) $p->email_perguruan_tinggi)) === $userEmail);
            if ($byEmail) {
                return $byEmail;
            }
        }

        // 2. Exact key / spaceless key / username match / phonetic match
        foreach ($candidates as $p) {
            $pKey = $formatter->duplicateKey((string) $p->nama);
            $pCompact = str_replace(' ', '', $pKey);
            $pPhonetic = PresensiMesinImportService::phoneticName($pKey);

            if (
                ($userKey !== '' && $pKey === $userKey)
                || ($userCompact !== '' && $pCompact === $userCompact)
                || (strlen($usernameCompact) >= 6 && $pCompact === $usernameCompact)
                || ($userPhonetic !== '' && $pPhonetic === $userPhonetic)
            ) {
                return $p;
            }
        }

        // 3. Singkatan "M." -> "Muhammad"/"Mohammad", atau kemiripan tinggi (Levenshtein / inisial)
        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($candidates as $p) {
            $pKey = $formatter->duplicateKey((string) $p->nama);
            $pCompact = str_replace(' ', '', $pKey);

            // Kasus "m fadli luran" vs "muhammad fadli luran" atau "m firnanda" vs "mohammad firnanda"
            if (preg_match('/^m\s+(.+)$/', $userKey, $m) && preg_match('/^(?:muhammad|mohammad|mohamad)\s+(.+)$/', $pKey, $pm)) {
                if ($m[1] === $pm[1]) {
                    return $p;
                }
            }

            // Kasus inisial seperti "albertus l s" vs "albertus laurensius setyabudhi"
            $uWords = preg_split('/\s+/', $userKey) ?: [];
            $pWords = preg_split('/\s+/', $pKey) ?: [];
            if (count($uWords) >= 2 && count($uWords) === count($pWords) && $uWords[0] === $pWords[0] && strlen($uWords[0]) >= 4) {
                $initialsOk = true;
                for ($i = 1; $i < count($uWords); $i++) {
                    if ($uWords[$i] !== $pWords[$i] && ! (strlen($uWords[$i]) === 1 && str_starts_with($pWords[$i], $uWords[$i]))) {
                        $initialsOk = false;
                        break;
                    }
                }
                if ($initialsOk) {
                    return $p;
                }
            }

            // Kemiripan ejaan tinggi (mis. "rahman syaputra" vs "rahman syahputra", "maya richmawati" vs "maya richmayati")
            if (strlen($userCompact) >= 8 && strlen($pCompact) >= 8) {
                $dist = levenshtein($userCompact, $pCompact);
                similar_text($userCompact, $pCompact, $pct);
                if (($dist <= 2 || $pct >= 88.0) && $pct > $bestScore) {
                    $bestScore = $pct;
                    $bestMatch = $p;
                }
            }
        }

        return $bestMatch;
    }

    private function uniqueUsername(string $base): string
    {
        $candidate = substr($base, 0, 50);
        $i = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = substr($base, 0, 45).'_'.$i;
            $i++;
        }

        return $candidate;
    }

    private function uniqueEmail(string $username): string
    {
        $candidate = "{$username}@uis.ac.id";
        $i = 1;
        while (User::where('email', $candidate)->exists()) {
            $candidate = "{$username}{$i}@uis.ac.id";
            $i++;
        }

        return $candidate;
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
