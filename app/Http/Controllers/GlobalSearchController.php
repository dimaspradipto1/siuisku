<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $results = $this->performSearch($request->user(), $query, 25, 15, 15);

        return view('layouts.pages.search.index', [
            'query' => $query,
            'menus' => $results['menus'],
            'pegawais' => $results['pegawais'],
            'unitKerjas' => $results['unit_kerjas'],
            'users' => $results['users'],
            'totalResults' => $results['menus']->count()
                + $results['pegawais']->count()
                + $results['unit_kerjas']->count()
                + $results['users']->count(),
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json([
                'query' => '',
                'menus' => [],
                'pegawais' => [],
                'unit_kerjas' => [],
                'users' => [],
            ]);
        }

        $results = $this->performSearch($request->user(), $query, 6, 6, 4);

        return response()->json([
            'query' => $query,
            'menus' => $results['menus']->values()->all(),
            'pegawais' => $results['pegawais']->map(fn (Pegawai $p) => [
                'title' => trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama.($p->gelar_belakang ? ', '.$p->gelar_belakang : '')),
                'subtitle' => implode(' • ', array_filter([
                    $p->nip ? 'NIP: '.$p->nip : null,
                    $p->unitKerja?->nama,
                ])),
                'url' => route('pegawai.show', $p),
            ])->values()->all(),
            'unit_kerjas' => $results['unit_kerjas']->map(fn (UnitKerja $u) => [
                'title' => $u->nama,
                'subtitle' => 'Kode: '.$u->kode,
                'url' => Route::has('pegawai.index') ? route('pegawai.index', ['unit_kerja_id' => $u->id]) : route('dashboard'),
            ])->values()->all(),
            'users' => $results['users']->map(fn (User $u) => [
                'title' => $u->name,
                'subtitle' => $u->email ?: $u->username,
                'url' => Route::has('users.index') ? route('users.index') : route('dashboard'),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array{
     *     menus: Collection<int, array{title: string, category: string, url: string, icon: string}>,
     *     pegawais: Collection<int, Pegawai>,
     *     unit_kerjas: Collection<int, UnitKerja>,
     *     users: Collection<int, User>
     * }
     */
    private function performSearch(?User $user, string $query, int $menuLimit, int $pegawaiLimit, int $otherLimit): array
    {
        if ($query === '' || ! $user) {
            return [
                'menus' => collect(),
                'pegawais' => collect(),
                'unit_kerjas' => collect(),
                'users' => collect(),
            ];
        }

        $needle = mb_strtolower($query);

        $menus = collect($this->menuCatalog())
            ->filter(function (array $item) use ($user, $needle): bool {
                if (! Route::has($item['route'])) {
                    return false;
                }
                if ($item['permission'] !== null && ! $user->hasPermission($item['permission'])) {
                    return false;
                }

                $haystack = mb_strtolower($item['title'].' '.$item['category'].' '.($item['keywords'] ?? ''));

                return str_contains($haystack, $needle);
            })
            ->take($menuLimit)
            ->map(fn (array $item) => [
                'title' => $item['title'],
                'category' => $item['category'],
                'url' => route($item['route']),
                'icon' => $item['icon'],
            ])
            ->values();

        $pegawais = collect();
        if ($user->hasPermission('pegawai.view') && Schema::hasTable('pegawais')) {
            $pegawais = Pegawai::query()
                ->with(['unitKerja:id,nama', 'statusAktif:id,nama'])
                ->where(function ($q) use ($query): void {
                    $q->where('nama', 'like', "%{$query}%")
                        ->orWhere('nip', 'like', "%{$query}%")
                        ->orWhere('nidn', 'like', "%{$query}%")
                        ->orWhere('nuptk', 'like', "%{$query}%")
                        ->orWhere('gelar_depan', 'like', "%{$query}%")
                        ->orWhere('gelar_belakang', 'like', "%{$query}%")
                        ->orWhereHas('unitKerja', fn ($uq) => $uq->where('nama', 'like', "%{$query}%"));
                })
                ->orderBy('nama')
                ->limit($pegawaiLimit)
                ->get();
        }

        $unitKerjas = collect();
        if (Schema::hasTable('unit_kerjas')) {
            $unitKerjas = UnitKerja::query()
                ->where(function ($q) use ($query): void {
                    $q->where('nama', 'like', "%{$query}%")
                        ->orWhere('kode', 'like', "%{$query}%");
                })
                ->orderBy('nama')
                ->limit($otherLimit)
                ->get();
        }

        $users = collect();
        if ($user->hasPermission('users.view') && Schema::hasTable('users')) {
            $users = User::query()
                ->where(function ($q) use ($query): void {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('username', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%");
                })
                ->orderBy('name')
                ->limit($otherLimit)
                ->get();
        }

        return [
            'menus' => $menus,
            'pegawais' => $pegawais,
            'unit_kerjas' => $unitKerjas,
            'users' => $users,
        ];
    }

    /**
     * @return list<array{title: string, category: string, route: string, icon: string, permission: ?string, keywords?: string}>
     */
    private function menuCatalog(): array
    {
        return [
            ['title' => 'Dashboard', 'category' => 'Utama', 'route' => 'dashboard', 'icon' => 'bi-speedometer2', 'permission' => null, 'keywords' => 'beranda home ringkasan'],
            ['title' => 'Data Pegawai', 'category' => 'Utama', 'route' => 'pegawai.index', 'icon' => 'bi-people', 'permission' => 'pegawai.view', 'keywords' => 'dosen tendik karyawan sdm import'],
            ['title' => 'Pusat Notifikasi', 'category' => 'Akun', 'route' => 'notifications.index', 'icon' => 'bi-bell', 'permission' => null, 'keywords' => 'pemberitahuan alert'],
            ['title' => 'Profil Saya', 'category' => 'Akun', 'route' => 'profile.index', 'icon' => 'bi-person', 'permission' => null, 'keywords' => 'akun password foto'],
            ['title' => 'Activity Log', 'category' => 'Akun', 'route' => 'activity.index', 'icon' => 'bi-activity', 'permission' => null, 'keywords' => 'riwayat aktivitas'],

            // Operasional
            ['title' => 'Setting Kehadiran', 'category' => 'Operasional › Kehadiran', 'route' => 'setting-kehadiran.index', 'icon' => 'bi-gear', 'permission' => 'kehadiran.view', 'keywords' => 'presensi absensi gedung radius'],
            ['title' => 'Shift Kerja', 'category' => 'Operasional › Kehadiran', 'route' => 'shift-kerja.index', 'icon' => 'bi-clock', 'permission' => 'kehadiran.view', 'keywords' => 'jadwal jam kerja'],
            ['title' => 'Daftar Presensi Harian', 'category' => 'Operasional › Kehadiran', 'route' => 'presensi-harian.index', 'icon' => 'bi-calendar-check', 'permission' => 'kehadiran.view', 'keywords' => 'absen harian'],
            ['title' => 'Presensi Mesin', 'category' => 'Operasional › Kehadiran', 'route' => 'presensi-mesin.index', 'icon' => 'bi-fingerprint', 'permission' => 'kehadiran.view', 'keywords' => 'fingerprint mesin'],
            ['title' => 'Periode Cuti', 'category' => 'Operasional › Cuti', 'route' => 'periode-cuti.index', 'icon' => 'bi-calendar-range', 'permission' => 'cuti.view'],
            ['title' => 'Jatah Cuti', 'category' => 'Operasional › Cuti', 'route' => 'jatah-cuti.index', 'icon' => 'bi-calendar2-check', 'permission' => 'cuti.view'],
            ['title' => 'Pengajuan Cuti', 'category' => 'Operasional › Cuti', 'route' => 'pengajuan-cuti.index', 'icon' => 'bi-calendar-plus', 'permission' => 'cuti.view'],
            ['title' => 'Pengajuan Izin', 'category' => 'Operasional › Cuti', 'route' => 'pengajuan-izin.index', 'icon' => 'bi-clipboard-check', 'permission' => 'cuti.view'],
            ['title' => 'Dokumen Internal', 'category' => 'Operasional', 'route' => 'dokumen-internal.index', 'icon' => 'bi-file-earmark-text', 'permission' => 'dokumen-internal.view', 'keywords' => 'sk surat edaran'],
            ['title' => 'Profil Gaji Pegawai', 'category' => 'Operasional › Payroll', 'route' => 'payroll-profile.index', 'icon' => 'bi-person-vcard', 'permission' => 'pegawai.view', 'keywords' => 'gaji tmt ptkp mkg'],
            ['title' => 'Pinjaman Pegawai', 'category' => 'Operasional › Payroll', 'route' => 'pinjaman-pegawai.index', 'icon' => 'bi-cash-stack', 'permission' => 'pegawai.view', 'keywords' => 'cicilan hutang kasbon'],
            ['title' => 'Proses & Slip Gaji', 'category' => 'Operasional › Payroll', 'route' => 'proses-payroll.index', 'icon' => 'bi-receipt', 'permission' => 'pegawai.view', 'keywords' => 'generate payroll slip gaji thp'],

            // Validasi Data
            ['title' => 'Setting Validasi', 'category' => 'Validasi Data', 'route' => 'setting-validasi.index', 'icon' => 'bi-sliders', 'permission' => 'validasi.view'],
            ['title' => 'Monitoring Validasi', 'category' => 'Validasi Data', 'route' => 'monitoring-validasi.index', 'icon' => 'bi-display', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Keluarga', 'category' => 'Validasi Data', 'route' => 'validasi-keluarga.index', 'icon' => 'bi-people', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Homebase', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-homebase.index', 'icon' => 'bi-building', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Pangkat', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-pangkat.index', 'icon' => 'bi-award', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Klasifikasi SDM', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-klasifikasi-sdm.index', 'icon' => 'bi-diagram-3', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Jabatan Fungsional', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-jabatan-fungsional.index', 'icon' => 'bi-briefcase', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Jabatan Struktural', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-jabatan-struktural.index', 'icon' => 'bi-diagram-2', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Hubungan Kerja', 'category' => 'Validasi Data › Kepegawaian', 'route' => 'validasi-hubungan-kerja.index', 'icon' => 'bi-link-45deg', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Pendidikan Formal', 'category' => 'Validasi Data › Kualifikasi', 'route' => 'validasi-pendidikan-formal.index', 'icon' => 'bi-mortarboard', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Diklat', 'category' => 'Validasi Data › Kualifikasi', 'route' => 'validasi-diklat.index', 'icon' => 'bi-journal-bookmark', 'permission' => 'validasi.view'],
            ['title' => 'Validasi Riwayat Pekerjaan', 'category' => 'Validasi Data › Kualifikasi', 'route' => 'validasi-riwayat-pekerjaan.index', 'icon' => 'bi-briefcase', 'permission' => 'validasi.view'],

            // Referensi
            ['title' => 'Unit Kerja', 'category' => 'Referensi › Kepegawaian', 'route' => 'unit-kerja.index', 'icon' => 'bi-building', 'permission' => 'unit-kerja.view', 'keywords' => 'fakultas prodi biro lembaga'],
            ['title' => 'Status Aktif', 'category' => 'Referensi › Kepegawaian', 'route' => 'status-aktif.index', 'icon' => 'bi-check-circle', 'permission' => 'status-aktif.view'],
            ['title' => 'Hubungan Kerja', 'category' => 'Referensi › Kepegawaian', 'route' => 'hubungan-kerja.index', 'icon' => 'bi-link', 'permission' => 'hubungan-kerja.view'],
            ['title' => 'Pangkat / Golongan', 'category' => 'Referensi › Kepegawaian', 'route' => 'pangkat.index', 'icon' => 'bi-star', 'permission' => 'pangkat.view'],
            ['title' => 'Klasifikasi SDM', 'category' => 'Referensi › Kepegawaian', 'route' => 'klasifikasi-sdm.index', 'icon' => 'bi-tags', 'permission' => 'klasifikasi-sdm.view', 'keywords' => 'jabatan akademik'],
            ['title' => 'Jabatan Fungsional', 'category' => 'Referensi › Kepegawaian', 'route' => 'jabatan-fungsional.index', 'icon' => 'bi-person-badge', 'permission' => 'jabatan-fungsional.view'],
            ['title' => 'Jabatan Struktural', 'category' => 'Referensi › Kepegawaian', 'route' => 'jabatan-struktural.index', 'icon' => 'bi-diagram-3', 'permission' => 'jabatan-struktural.view'],
            ['title' => 'Gelar Akademik', 'category' => 'Referensi › Kepegawaian', 'route' => 'gelar-akademik.index', 'icon' => 'bi-mortarboard', 'permission' => 'gelar-akademik.view'],
            ['title' => 'Jenis Kehadiran', 'category' => 'Referensi › Kehadiran', 'route' => 'jenis-kehadiran.index', 'icon' => 'bi-clock-history', 'permission' => 'jenis-kehadiran.view'],
            ['title' => 'Jenis Cuti', 'category' => 'Referensi › Kehadiran', 'route' => 'jenis-cuti.index', 'icon' => 'bi-calendar-x', 'permission' => 'jenis-cuti.view'],
            ['title' => 'Jenis Izin', 'category' => 'Referensi › Kehadiran', 'route' => 'jenis-izin.index', 'icon' => 'bi-card-checklist', 'permission' => 'jenis-izin.view'],
            ['title' => 'Hari Libur', 'category' => 'Referensi › Kehadiran', 'route' => 'hari-libur.index', 'icon' => 'bi-calendar-event', 'permission' => 'hari-libur.view'],
            ['title' => 'Jam Kerja', 'category' => 'Referensi › Kehadiran', 'route' => 'jam-kerja.index', 'icon' => 'bi-alarm', 'permission' => 'jam-kerja.view'],
            ['title' => 'Agama', 'category' => 'Referensi › Pelengkap', 'route' => 'agama.index', 'icon' => 'bi-book', 'permission' => 'agama.view'],
            ['title' => 'Bank', 'category' => 'Referensi › Pelengkap', 'route' => 'bank.index', 'icon' => 'bi-bank', 'permission' => 'bank.view'],
            ['title' => 'Suku', 'category' => 'Referensi › Pelengkap', 'route' => 'suku.index', 'icon' => 'bi-globe', 'permission' => 'suku.view'],
            ['title' => 'Golongan Darah', 'category' => 'Referensi › Pelengkap', 'route' => 'golongan-darah.index', 'icon' => 'bi-droplet', 'permission' => 'golongan-darah.view'],

            // Referensi Payroll
            ['title' => 'Status Pajak (PTKP & TER)', 'category' => 'Referensi › Payroll', 'route' => 'status-pajak.index', 'icon' => 'bi-percent', 'permission' => 'referensi.view', 'keywords' => 'pph 21 ptkp ter pajak'],
            ['title' => 'Periode Payroll (25–25)', 'category' => 'Referensi › Payroll', 'route' => 'periode-payroll.index', 'icon' => 'bi-calendar-range', 'permission' => 'referensi.view', 'keywords' => 'gaji periode cutoff 25'],
            ['title' => 'Sumber Dana', 'category' => 'Referensi › Payroll', 'route' => 'sumber-dana.index', 'icon' => 'bi-wallet2', 'permission' => 'referensi.view', 'keywords' => 'pembayaran rekening bank yayasan'],
            ['title' => 'Komponen Gaji', 'category' => 'Referensi › Payroll', 'route' => 'komponen-gaji.index', 'icon' => 'bi-list-ul', 'permission' => 'referensi.view', 'keywords' => 'tunjangan potongan pendapatan'],
            ['title' => 'MKG / Skala Gaji Pokok', 'category' => 'Referensi › Payroll', 'route' => 'skala-gaji.index', 'icon' => 'bi-table', 'permission' => 'referensi.view', 'keywords' => 'mkg masa kerja golongan gp bpjs umk'],
            ['title' => 'Potongan Rutin', 'category' => 'Referensi › Payroll', 'route' => 'potongan-rutin.index', 'icon' => 'bi-dash-circle', 'permission' => 'referensi.view', 'keywords' => 'pengajian infaq koperasi'],
            ['title' => 'Jenis Pinjaman', 'category' => 'Referensi › Payroll', 'route' => 'jenis-pinjaman.index', 'icon' => 'bi-cash-stack', 'permission' => 'referensi.view', 'keywords' => 'cicilan kasbon bank yayasan'],
            ['title' => 'Penandatangan Slip Gaji', 'category' => 'Referensi › Payroll', 'route' => 'penandatangan-slip.index', 'icon' => 'bi-pen', 'permission' => 'referensi.view', 'keywords' => 'ttd tanda tangan slip gaji yayasan'],

            // Pengaturan
            ['title' => 'Pengaturan Modul', 'category' => 'Pengaturan', 'route' => 'pengaturan-modul.index', 'icon' => 'bi-grid', 'permission' => 'pengaturan-modul.view'],
            ['title' => 'Users / Pengguna', 'category' => 'Pengaturan', 'route' => 'users.index', 'icon' => 'bi-person-gear', 'permission' => 'users.view', 'keywords' => 'user akun login'],
            ['title' => 'Hak Akses', 'category' => 'Pengaturan', 'route' => 'hak-akses.index', 'icon' => 'bi-shield-lock', 'permission' => 'hak-akses.view', 'keywords' => 'role permission'],
        ];
    }
}
