<?php

namespace Database\Seeders;

use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Otk2024UserRoleSeeder extends Seeder
{
    /**
     * Akun yang tidak boleh diubah role/unit-nya sesuai kebijakan sistem.
     *
     * @var array<int, string>
     */
    public const PROTECTED_USERNAMES = [
        'superadmin',
        'admin',
        'dimas',
        'rusdi',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('user_roles') || ! Schema::hasTable('roles')) {
            return;
        }

        $simpeg = Modul::where('kode', 'simpeg')->first() ?? Modul::first();
        if (! $simpeg) {
            return;
        }

        $rolesByKode = Role::pluck('id', 'kode')->all();
        $unitsByKode = UnitKerja::pluck('id', 'kode')->all();
        $jabatanByKode = JenisJabatanStruktural::pluck('id', 'kode')->all();

        $defaultUnitId = $unitsByKode['171033'] ?? $unitsByKode['UIS'] ?? UnitKerja::value('id');
        $staffRoleId = $rolesByKode['staff'] ?? null;

        $resolveUnit = static function (?string $kode) use ($unitsByKode, $defaultUnitId): ?int {
            if (! $kode) {
                return $defaultUnitId;
            }
            if (isset($unitsByKode[$kode])) {
                return (int) $unitsByKode[$kode];
            }
            if ($kode === 'FIK' && isset($unitsByKode['FIKES'])) {
                return (int) $unitsByKode['FIKES'];
            }
            if ($kode === 'FST' && isset($unitsByKode['FT'])) {
                return (int) $unitsByKode['FT'];
            }

            return $defaultUnitId;
        };

        /**
         * Pemetaan resmi OTK Universitas Ibnu Sina Tahun 2024-2029 (ICT -> LPTI).
         * Format: email => ['roles' => [...], 'unit' => unit_kode, 'jabatan' => jenis_jabatan_kode]
         * Catatan: superadmin, admin, dimas (Dimas Pradipto), dan rusdi (Rusdiyanto) sengaja dikecualikan.
         */
        $otkMap = [
            // 1. Pimpinan Universitas
            'larisang@uis.ac.id' => ['roles' => ['pimpinan_universitas', 'staff'], 'unit' => '171033', 'jabatan' => 'R'],
            'fitri.sari@uis.ac.id' => ['roles' => ['pimpinan_universitas', 'staff'], 'unit' => '171033', 'jabatan' => 'WR1'],
            'andi.auliya@uis.ac.id' => ['roles' => ['pimpinan_universitas', 'staff'], 'unit' => '171033', 'jabatan' => 'WR2'],
            'sumardin@uis.ac.id' => ['roles' => ['pimpinan_universitas', 'staff'], 'unit' => '171033', 'jabatan' => 'WR3'],

            // 2. BAAK (WR I)
            'leni.utami@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'BAAK', 'jabatan' => 'KBBAAK'],
            'fadli@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BAAK', 'jabatan' => 'KBAKAD'],
            'andi.fariz@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAAK', 'jabatan' => 'STAKFEB'],
            'albar@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAAK', 'jabatan' => 'STAKFT'],
            'juhanda@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAAK', 'jabatan' => 'STAKFIK'],
            'adnan@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BAAK', 'jabatan' => 'KBALK'],
            'metanilasari@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAAK', 'jabatan' => 'STSLNP'],
            'andi.ricky@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAAK', 'jabatan' => 'STSLIJ'],

            // 3. Perpustakaan (WR I)
            'hasan.husen@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'PERPUS', 'jabatan' => 'KPERP'],
            'nishfu@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'PERPUS', 'jabatan' => 'PUST'],

            // 4. BAUK (WR II)
            'andihidaya@uis.ac.id' => ['roles' => ['kepala_lembaga', 'keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'KBBAUK'],
            'maisyita.risma@uis.ac.id' => ['roles' => ['keuangan_bauk', 'kepala_bidang', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'KBKEU'],
            'andi.saidah@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'KASIR'],
            'shinta.wahyuni@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFEB'],
            'zhalfa.putri@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFEB'],
            'umi@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFT'],
            'maisarah@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFT'],
            'vitrizky@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFIK'],
            'salsabilarivania@uis.ac.id' => ['roles' => ['keuangan_bauk', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEUFIK'],
            'nurmayunita@uis.ac.id' => ['roles' => ['kabid_sdm', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'KBSDMU'],
            'ishak@uis.ac.id' => ['roles' => ['operator_sdm', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'OPSDM'],
            'rosalina@uis.ac.id' => ['roles' => ['staff_kepegawaian', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'STKEP'],
            'andi.khairunnisa@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BAUK', 'jabatan' => 'KBSARP'],
            'choirulanam@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAUK', 'jabatan' => 'ADMSARP'],
            'apriyadi@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAUK', 'jabatan' => 'STSARP'],
            'taher@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAUK', 'jabatan' => 'STSARP'],
            'andi.awal@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BAUK', 'jabatan' => 'TUBAUK'],

            // 5. LPTI (WR II — ICT diganti LPTI)
            'ropianto@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'LPTI', 'jabatan' => 'KLPTI'],
            'andi.muamar@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'LPTI', 'jabatan' => 'DPSI'],
            'dicky@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'LPTI', 'jabatan' => 'DIJT'],

            // 6. Biro Kemahasiswaan, Alumni, Kerjasama, Perencanaan & Pengembangan (WR III)
            'herdianti@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBKAPP'],
            'andiakbar@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBHP'],
            'novan@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STDOK'],
            'ragaprasandi@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STHUM'],
            'taslimahudin@gmail.com' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STWEB'],
            'amirullah@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBKJS'],
            'agus.s@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STKJSI'],
            'mardalisa@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STKJSN'],
            'basar@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBKMH'],
            'rasmin@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STKMHKIP'],
            'andimahdi1991@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STKMHOR'],
            'azmil@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STKMHSN'],
            'ahmadi@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBPKAK'],
            'lailatulqadry@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'BKAKP', 'jabatan' => 'STPKAK'],
            'agussuryadi@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'BKAKP', 'jabatan' => 'KBPP'],

            // 7. LPPM
            'ice.irawati@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'LPPM', 'jabatan' => 'KLPPM'],
            'yandraa.rivaldo@gmail.com' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPPM', 'jabatan' => 'KBPEN'],
            'khoerunnisas@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPPM', 'jabatan' => 'KBPKM'],
            'marlina.umar@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'LPPM', 'jabatan' => 'STLPPM'],
            'nanda@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPPM', 'jabatan' => 'KBHKI'],

            // 8. LPMI
            'roni@uis.ac.id' => ['roles' => ['kepala_lembaga', 'staff'], 'unit' => 'LPMI', 'jabatan' => 'KLPMI'],
            'novihendriadi@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPMI', 'jabatan' => 'KBSPMI'],
            'indah.kusuma@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPMI', 'jabatan' => 'KBSOSPM'],
            'chinta@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPMI', 'jabatan' => 'KBAKDOK'],
            'wanintan@uis.ac.id' => ['roles' => ['kepala_bidang', 'staff'], 'unit' => 'LPMI', 'jabatan' => 'KBEAM'],

            // 9. Fakultas Ekonomi dan Bisnis (FEB)
            'sabri@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FEB', 'jabatan' => 'DFB'],
            'mulyadi@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FEB', 'jabatan' => 'WFB1'],
            'ita@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FEB', 'jabatan' => 'WFB2'],
            'septa@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '61201', 'jabatan' => 'KPMNJ'],
            'inakurniati@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '61201', 'jabatan' => 'SPMNJ'],
            'maya@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '62201', 'jabatan' => 'KPAKT'],
            'khadijah_mak@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '62201', 'jabatan' => 'SPAKT'],
            'hendri.herman@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '61101', 'jabatan' => 'KPMM'],
            'andika@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FEB', 'jabatan' => 'UPMIFB'],
            'dewi.permata.sari@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FEB', 'jabatan' => 'UPPMFB'],
            'rahman@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FEB', 'jabatan' => 'TUPASCFEB'],
            'mohammad.firnanda@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FEB', 'jabatan' => 'HUMFEB'],

            // 10. Fakultas Teknik (FST)
            'sanusi@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FST', 'jabatan' => 'DFT'],
            'okta@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FST', 'jabatan' => 'WFT1'],
            'hepy@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FST', 'jabatan' => 'WFT2'],
            'herman@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '26201', 'jabatan' => 'KPTI'],
            'rizki.ph@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '26201', 'jabatan' => 'SPTI'],
            'army@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '55201', 'jabatan' => 'KPTISI'],
            'atmanluckyf@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '55201', 'jabatan' => 'SPTISI'],
            'abyan@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '63315', 'jabatan' => 'KPTLP'],
            'afrina@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'UPMIFT'],
            'ery@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'KUPPMFT'],
            'nofri.yudi@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'STUPPMFT'],
            'lutfia@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'STLABTI'],
            'mardinur@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'STLABKOM'],
            'yuzul@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'STLABPP'],
            'mutiaraayu@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'KHUPFT'],
            'andi.amin@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FST', 'jabatan' => 'STHUPFT'],

            // 11. Fakultas Ilmu Kesehatan (FIKES / FIK)
            'hengky.oktarizal@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FIK', 'jabatan' => 'DFK'],
            'elsusi@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FIK', 'jabatan' => 'WFK1'],
            'rizqi.ulla@uis.ac.id' => ['roles' => ['pimpinan_fakultas', 'staff'], 'unit' => 'FIK', 'jabatan' => 'WFK2'],
            'trisna.dewita@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '13261', 'jabatan' => 'KPK3'],
            'trisna.jayati@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '13261', 'jabatan' => 'SPK3'],
            'muhammad.kafit@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '13251', 'jabatan' => 'KPKESL'],
            'hafez@uis.ac.id' => ['roles' => ['pimpinan_prodi', 'staff'], 'unit' => '13251', 'jabatan' => 'SPKESL'],
            'novela.sari@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'UPMIFK'],
            'fajar@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'GKMFK'],
            'anita.pramawati@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'UPPMFK'],
            'jamal@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'LABFIK'],
            'perawati.selfia@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'TUFIK'],
            'ujang@uis.ac.id' => ['roles' => ['staff'], 'unit' => 'FIK', 'jabatan' => 'HUMFIK'],
        ];

        $users = User::with(['pegawai', 'userRoles.role'])->get();

        foreach ($users as $user) {
            $usernameLower = strtolower((string) $user->username);
            $emailLower = strtolower((string) $user->email);

            // Lindungi Super Admin, Admin, Dimas Pradipto, dan Rusdiyanto
            if (
                in_array($usernameLower, self::PROTECTED_USERNAMES, true)
                || $user->isSuperAdmin()
            ) {
                continue;
            }

            if (isset($otkMap[$emailLower])) {
                $cfg = $otkMap[$emailLower];
                $unitId = $resolveUnit($cfg['unit']);
                $jabatanId = isset($jabatanByKode[$cfg['jabatan']]) ? (int) $jabatanByKode[$cfg['jabatan']] : null;
                $jabatanNama = $jabatanId ? JenisJabatanStruktural::where('id', $jabatanId)->value('nama') : null;

                // Bersihkan duplikat/plotting lama dan pasang role OTK yang tepat (termasuk role staff)
                $user->userRoles()->where('modul_id', $simpeg->id)->delete();

                foreach ($cfg['roles'] as $roleKode) {
                    $roleId = $rolesByKode[$roleKode] ?? null;
                    if (! $roleId) {
                        continue;
                    }

                    UserRole::firstOrCreate([
                        'user_id' => $user->id,
                        'modul_id' => $simpeg->id,
                        'role_id' => (int) $roleId,
                        'unit_kerja_id' => $unitId,
                        'jenis_jabatan_struktural_id' => $jabatanId,
                    ]);
                }

                if ($jabatanNama) {
                    $user->update(['roles' => $jabatanNama]);
                }

                if ($user->pegawai && $unitId && ! $user->pegawai->unit_kerja_id) {
                    $user->pegawai->update(['unit_kerja_id' => $unitId]);
                }
            } elseif ($staffRoleId) {
                // Pastikan seluruh staff/pengguna lain minimal memiliki role staff di user_roles
                $hasStaff = $user->userRoles->contains(fn (UserRole $ur) => (int) $ur->role_id === (int) $staffRoleId);
                if (! $hasStaff) {
                    UserRole::firstOrCreate([
                        'user_id' => $user->id,
                        'modul_id' => $simpeg->id,
                        'role_id' => (int) $staffRoleId,
                        'unit_kerja_id' => $user->pegawai?->unit_kerja_id ?: $defaultUnitId,
                        'jenis_jabatan_struktural_id' => null,
                    ]);
                }
            }
        }
    }
}
