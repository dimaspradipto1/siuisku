<?php

namespace App\Services;

use App\Http\Controllers\PortalPegawaiController;
use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OtkExcelImportService
{
    private const PROTECTED_USERNAMES = ['superadmin', 'admin', 'dimas', 'rusdi'];

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Data OTK
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import OTK');
        $headers = [
            'Username / NUP / Nama Pegawai',
            'Unit Kerja (OTK)',
            'Jabatan Struktural (OTK)',
            'Role Hak Akses',
            'Modul',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $samples = [
            ['ropianto', 'Lembaga Pengembangan Teknologi Informasi (LPTI)', 'Kepala LPTI', 'Staff, Dosen, Kepala Lembaga / Biro', 'SIMPEG'],
            ['andi_khairunnisa', 'Biro Administrasi Umum dan Keuangan (BAUK)', 'Kabid. Sarana dan Prasarana', 'Staff, Kepala Bidang', 'SIMPEG'],
            ['apriyadi', 'Biro Administrasi Umum dan Keuangan (BAUK)', 'Staff Sarpras', 'Staff', 'SIMPEG'],
        ];
        $sheet->fromArray($samples, null, 'A2');

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1D3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle('A2:E4')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']]],
        ]);
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Referensi Role, Unit Kerja & Jabatan Struktural
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi Kode');
        $refSheet->fromArray([
            ['KODE ROLE', 'NAMA ROLE', '', 'KODE UNIT', 'NAMA UNIT KERJA', '', 'KODE JABATAN', 'NAMA JABATAN STRUKTURAL'],
        ], null, 'A1');
        $refSheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F766E']],
        ]);

        $roles = Role::orderedByLevel()->get(['kode', 'nama'])->values();
        $units = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['kode', 'nama'])->values();
        $jabatans = JenisJabatanStruktural::query()->orderBy('urutan')->orderBy('nama')->get(['kode', 'nama'])->values();

        $maxRows = max($roles->count(), $units->count(), $jabatans->count());
        for ($i = 0; $i < $maxRows; $i++) {
            $r = $i + 2;
            if (isset($roles[$i])) {
                $refSheet->setCellValue("A{$r}", $roles[$i]->kode);
                $refSheet->setCellValue("B{$r}", $roles[$i]->nama);
            }
            if (isset($units[$i])) {
                $refSheet->setCellValue("D{$r}", $units[$i]->kode);
                $refSheet->setCellValue("E{$r}", $units[$i]->nama);
            }
            if (isset($jabatans[$i])) {
                $refSheet->setCellValue("G{$r}", $jabatans[$i]->kode);
                $refSheet->setCellValue("H{$r}", $jabatans[$i]->nama);
            }
        }
        foreach (range('A', 'H') as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-import-otk.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{processed: int, users_updated: int, units_created: int, jabatans_created: int, roles_synced: int, skipped: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, string $mode = 'merge'): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $spreadsheet = $reader->load($file->getRealPath());
        $rawRows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);

        $stats = [
            'processed' => 0,
            'users_updated' => 0,
            'units_created' => 0,
            'jabatans_created' => 0,
            'roles_synced' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        if (count($rawRows) < 2) {
            $stats['errors'][] = 'File Excel tidak berisi baris data OTK.';

            return $stats;
        }

        $headers = array_map(
            static fn ($h) => trim((string) preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim((string) $h))), '_'),
            array_shift($rawRows)
        );

        $defaultModul = Modul::query()->where('kode', 'simpeg')->first() ?? Modul::query()->orderBy('urutan')->first();
        $modulsByKode = Modul::query()->get()->keyBy(fn (Modul $m) => mb_strtolower($m->kode));
        $rolesAll = Role::query()->get();
        $rolesByKey = [];
        foreach ($rolesAll as $role) {
            $rolesByKey[mb_strtolower(trim($role->kode))] = $role;
            $rolesByKey[mb_strtolower(trim($role->nama))] = $role;
        }
        $superAdminRoleId = $rolesByKey['super_admin']?->id;
        $staffRoleId = $rolesByKey['staff']?->id;
        $dosenRoleId = $rolesByKey['dosen']?->id;

        $users = User::query()->get();
        $usersByUsername = $users->keyBy(fn (User $u) => mb_strtolower(trim((string) $u->username)));
        $usersByEmail = $users->keyBy(fn (User $u) => mb_strtolower(trim((string) $u->email)));
        $usersByCleanName = [];
        foreach ($users as $u) {
            $clean = PortalPegawaiController::cleanPersonName((string) $u->name);
            if ($clean !== '') {
                $usersByCleanName[$clean] ??= $u;
            }
        }
        $pegawaisByNip = Pegawai::query()
            ->whereNotNull('user_id')
            ->whereNotNull('nip')
            ->where('nip', '<>', '')
            ->get(['user_id', 'nip'])
            ->keyBy(fn (Pegawai $p) => mb_strtolower(trim((string) $p->nip)));

        $unitsByKey = [];
        foreach (UnitKerja::query()->get() as $u) {
            $unitsByKey[mb_strtolower(trim((string) $u->kode))] = $u;
            $unitsByKey[mb_strtolower(trim((string) $u->nama))] = $u;
        }

        $jabatansByKey = [];
        foreach (JenisJabatanStruktural::query()->get() as $j) {
            $jabatansByKey[mb_strtolower(trim((string) $j->kode))] = $j;
            $jabatansByKey[mb_strtolower(trim((string) $j->nama))] = $j;
        }

        // Parse semua baris dulu agar bisa dikelompokkan per user bila satu user muncul di beberapa baris
        $parsedPerUser = [];

        foreach ($rawRows as $idx => $r) {
            $rowNumber = $idx + 2;
            $assoc = [];
            foreach ($headers as $colIdx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $r[$colIdx] ?? null;
                }
            }

            $userKey = self::pickValue($assoc, ['username_nup_nama_pegawai', 'nama_pengguna_username_nup', 'username', 'pengguna', 'nama_pegawai', 'nama', 'nup', 'nip']);
            $unitRaw = self::pickValue($assoc, ['unit_kerja_otk', 'unit_kerja', 'unit', 'biro_lembaga_fakultas']);
            $jabatanRaw = self::pickValue($assoc, ['jabatan_struktural_otk', 'jabatan_struktural', 'jabatan']);
            $rolesRaw = self::pickValue($assoc, ['role_hak_akses', 'role', 'roles', 'hak_akses']);
            $modulRaw = self::pickValue($assoc, ['modul', 'kode_modul']);

            if ($userKey === '' && $unitRaw === '' && $jabatanRaw === '' && $rolesRaw === '') {
                continue;
            }

            $stats['processed']++;

            $user = $this->resolveUser($userKey, $usersByUsername, $usersByEmail, $usersByCleanName, $pegawaisByNip, $users);
            if (! $user) {
                $stats['skipped']++;
                $stats['errors'][] = "Baris {$rowNumber}: Pengguna \"{$userKey}\" tidak ditemukan.";

                continue;
            }

            // Proteksi akun inti agar tidak tertimpa/rusak secara tidak sengaja
            if (in_array(mb_strtolower((string) $user->username), self::PROTECTED_USERNAMES, true)) {
                $stats['skipped']++;

                continue;
            }

            $modul = ($modulRaw !== '' && isset($modulsByKode[mb_strtolower($modulRaw)]))
                ? $modulsByKode[mb_strtolower($modulRaw)]
                : $defaultModul;

            // Resolve atau auto-create Unit Kerja baru
            $unit = null;
            if ($unitRaw !== '') {
                $uKey = mb_strtolower($unitRaw);
                if (isset($unitsByKey[$uKey])) {
                    $unit = $unitsByKey[$uKey];
                } else {
                    $unit = UnitKerja::create([
                        'kode' => $this->uniqueCode($unitRaw, 'unit_kerjas', 'UNIT'),
                        'nama' => mb_substr($unitRaw, 0, 150),
                        'jenis' => $this->inferUnitJenis($unitRaw),
                        'urutan' => (int) UnitKerja::max('urutan') + 1,
                    ]);
                    $unitsByKey[mb_strtolower($unit->kode)] = $unit;
                    $unitsByKey[mb_strtolower($unit->nama)] = $unit;
                    $stats['units_created']++;
                }
            }

            // Resolve atau auto-create Jabatan Struktural baru
            $jabatan = null;
            if ($jabatanRaw !== '') {
                $jKey = mb_strtolower($jabatanRaw);
                if (isset($jabatansByKey[$jKey])) {
                    $jabatan = $jabatansByKey[$jKey];
                } else {
                    $jabatan = JenisJabatanStruktural::create([
                        'kode' => $this->uniqueCode($jabatanRaw, 'jenis_jabatan_strukturals', 'JAB'),
                        'nama' => mb_substr($jabatanRaw, 0, 150),
                        'urutan' => (int) JenisJabatanStruktural::max('urutan') + 1,
                    ]);
                    $jabatansByKey[mb_strtolower($jabatan->kode)] = $jabatan;
                    $jabatansByKey[mb_strtolower($jabatan->nama)] = $jabatan;
                    $stats['jabatans_created']++;
                }
            }

            // Resolve Role (bisa multi-role dipisah koma / titik koma)
            $resolvedRoles = [];
            if ($rolesRaw !== '') {
                $parts = preg_split('/[,;|]+/', $rolesRaw) ?: [];
                foreach ($parts as $part) {
                    $pKey = mb_strtolower(trim($part));
                    if ($pKey === '') {
                        continue;
                    }
                    if (isset($rolesByKey[$pKey])) {
                        $resolvedRoles[$rolesByKey[$pKey]->id] = $rolesByKey[$pKey];
                    }
                }
            }

            if ($resolvedRoles === []) {
                $inferredKode = $this->inferRoleKodeFromJabatan($jabatanRaw);
                if ($inferredKode !== null && isset($rolesByKey[$inferredKode])) {
                    $resolvedRoles[$rolesByKey[$inferredKode]->id] = $rolesByKey[$inferredKode];
                }
                if ($staffRoleId && isset($rolesByKey['staff'])) {
                    $resolvedRoles[$staffRoleId] = $rolesByKey['staff'];
                }
            }

            $parsedPerUser[$user->id] ??= [
                'user' => $user,
                'entries' => [],
                'primary_unit_id' => null,
                'primary_jabatan_id' => null,
            ];

            if ($unit && $parsedPerUser[$user->id]['primary_unit_id'] === null) {
                $parsedPerUser[$user->id]['primary_unit_id'] = $unit->id;
            }
            if ($jabatan && $parsedPerUser[$user->id]['primary_jabatan_id'] === null) {
                $parsedPerUser[$user->id]['primary_jabatan_id'] = $jabatan->id;
            }

            foreach ($resolvedRoles as $role) {
                $parsedPerUser[$user->id]['entries'][] = [
                    'modul_id' => $modul?->id,
                    'role_id' => $role->id,
                    'role_kode' => $role->kode,
                    'unit_kerja_id' => $unit?->id,
                    'jenis_jabatan_struktural_id' => $jabatan?->id,
                ];
            }
        }

        if ($parsedPerUser === []) {
            return $stats;
        }

        DB::transaction(function () use ($parsedPerUser, $mode, $superAdminRoleId, $staffRoleId, $dosenRoleId, &$stats): void {
            $protectedUserIds = User::query()
                ->whereIn(DB::raw('LOWER(username)'), self::PROTECTED_USERNAMES)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Mode Full Sync: bersihkan plotting struktural lama untuk user non-terproteksi
            // (tetap mempertahankan role super_admin, staff, dan dosen agar tidak mengunci siapa pun)
            if ($mode === 'full_sync') {
                $preserveRoleIds = array_values(array_filter([$superAdminRoleId, $staffRoleId, $dosenRoleId]));
                UserRole::query()
                    ->when($protectedUserIds !== [], fn ($q) => $q->whereNotIn('user_id', $protectedUserIds))
                    ->when($preserveRoleIds !== [], fn ($q) => $q->whereNotIn('role_id', $preserveRoleIds))
                    ->delete();
            }

            foreach ($parsedPerUser as $userId => $bundle) {
                /** @var User $user */
                $user = $bundle['user'];

                // Di mode merge maupun full_sync, perbarui plotting non-super_admin milik user ini
                UserRole::query()
                    ->where('user_id', $user->id)
                    ->when($superAdminRoleId, fn ($q) => $q->where('role_id', '!=', $superAdminRoleId))
                    ->delete();

                $seenKeys = [];
                $primaryRoleKode = null;
                foreach ($bundle['entries'] as $entry) {
                    $dedupKey = implode('-', [
                        $entry['modul_id'] ?? 0,
                        $entry['role_id'],
                        $entry['unit_kerja_id'] ?? 0,
                    ]);
                    if (isset($seenKeys[$dedupKey])) {
                        continue;
                    }
                    $seenKeys[$dedupKey] = true;

                    UserRole::create([
                        'user_id' => $user->id,
                        'modul_id' => $entry['modul_id'],
                        'role_id' => $entry['role_id'],
                        'unit_kerja_id' => $entry['unit_kerja_id'],
                        'jenis_jabatan_struktural_id' => $entry['jenis_jabatan_struktural_id'],
                    ]);
                    $stats['roles_synced']++;

                    if ($primaryRoleKode === null || ($primaryRoleKode === 'staff' && $entry['role_kode'] !== 'staff')) {
                        $primaryRoleKode = $entry['role_kode'];
                    }
                }

                // Sinkronkan kolom legacy users.roles jika user bukan super_admin
                if ($primaryRoleKode !== null && ! in_array($user->roles, ['super_admin', 'admin'], true)) {
                    $user->update(['roles' => $primaryRoleKode]);
                }

                // Sinkronkan unit_kerja_id pada tabel pegawais (jabatan_struktural_id merujuk tabel jabatan_strukturals, bukan jenis_jabatan_strukturals)
                $pegawaiUpdate = [];
                if ($bundle['primary_unit_id'] !== null) {
                    $pegawaiUpdate['unit_kerja_id'] = $bundle['primary_unit_id'];
                }
                if ($bundle['primary_jabatan_id'] !== null) {
                    $jabatanNama = JenisJabatanStruktural::query()->whereKey($bundle['primary_jabatan_id'])->value('nama');
                    if (is_string($jabatanNama) && $jabatanNama !== '') {
                        $jsId = DB::table('jabatan_strukturals')
                            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($jabatanNama)])
                            ->value('id');
                        if ($jsId !== null) {
                            $pegawaiUpdate['jabatan_struktural_id'] = (int) $jsId;
                        }
                    }
                }
                if ($pegawaiUpdate !== []) {
                    Pegawai::query()->where('user_id', $user->id)->update($pegawaiUpdate);
                }

                $stats['users_updated']++;
            }
        });

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $keys
     */
    private static function pickValue(array $row, array $keys): string
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null && trim((string) $row[$k]) !== '') {
                return trim((string) $row[$k]);
            }
        }

        return '';
    }

    private function resolveUser(string $key, $byUsername, $byEmail, array $byCleanName, $pegawaisByNip, $allUsers): ?User
    {
        if ($key === '') {
            return null;
        }
        $lower = mb_strtolower($key);
        if (isset($byUsername[$lower])) {
            return $byUsername[$lower];
        }
        if (isset($byEmail[$lower])) {
            return $byEmail[$lower];
        }
        if (isset($pegawaisByNip[$lower])) {
            $uid = (int) $pegawaisByNip[$lower]->user_id;

            return $allUsers->firstWhere('id', $uid);
        }

        $clean = PortalPegawaiController::cleanPersonName($key);
        if ($clean !== '' && isset($byCleanName[$clean])) {
            return $byCleanName[$clean];
        }

        if (mb_strlen($clean) >= 4) {
            return $allUsers->first(function (User $u) use ($clean): bool {
                $uClean = PortalPegawaiController::cleanPersonName((string) $u->name);

                return $uClean !== '' && (str_contains($uClean, $clean) || str_contains($clean, $uClean));
            });
        }

        return null;
    }

    private function uniqueCode(string $name, string $table, string $prefix): string
    {
        $words = preg_split('/[\s\-\/]+/', preg_replace('/[^a-zA-Z0-9\s\-\/]/', '', $name) ?? '') ?: [];
        $acronym = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $acronym .= strtoupper(substr($w, 0, 2));
            }
            if (strlen($acronym) >= 8) {
                break;
            }
        }
        $base = substr($acronym ?: $prefix, 0, 12);
        $code = $base;
        $i = 1;
        while (DB::table($table)->where('kode', $code)->exists()) {
            $code = substr($base, 0, 9).$i++;
        }

        return $code;
    }

    private function inferUnitJenis(string $nama): string
    {
        $l = mb_strtolower($nama);
        if (str_contains($l, 'fakultas')) {
            return 'fakultas';
        }
        if (str_contains($l, 'prodi') || str_contains($l, 'program studi') || str_contains($l, 's1') || str_contains($l, 's2')) {
            return 'prodi';
        }
        if (str_contains($l, 'biro')) {
            return 'biro';
        }
        if (str_contains($l, 'lembaga') || str_contains($l, 'lpti') || str_contains($l, 'lppm') || str_contains($l, 'lpmi')) {
            return 'lembaga';
        }

        return 'unit';
    }

    private function inferRoleKodeFromJabatan(string $jabatan): ?string
    {
        $l = mb_strtolower($jabatan);
        if ($l === '') {
            return 'staff';
        }
        if (str_contains($l, 'rektor')) {
            return 'pimpinan_universitas';
        }
        if (str_contains($l, 'dekan')) {
            return 'pimpinan_fakultas';
        }
        if (str_contains($l, 'kaprodi') || str_contains($l, 'sekprodi') || str_contains($l, 'ketua prodi') || str_contains($l, 'sekretaris prodi')) {
            return 'pimpinan_prodi';
        }
        if (str_contains($l, 'kabid') && str_contains($l, 'sdm')) {
            return 'kabid_sdm';
        }
        if (str_contains($l, 'keuangan') || str_contains($l, 'akuntansi')) {
            return 'keuangan_bauk';
        }
        if (str_contains($l, 'kabid') || str_contains($l, 'kepala bidang')) {
            return 'kepala_bidang';
        }
        if (str_contains($l, 'kepala') || str_contains($l, 'ka.')) {
            return 'kepala_lembaga';
        }

        return 'staff';
    }
}
