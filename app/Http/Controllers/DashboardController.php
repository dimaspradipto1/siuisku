<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DokumenInternal;
use App\Models\HariLibur;
use App\Models\JatahCuti;
use App\Models\KeluargaPegawai;
use App\Models\Modul;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodePayroll;
use App\Models\PinjamanPegawai;
use App\Models\PresensiHarian;
use App\Models\PresensiMesin;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPegawai;
use App\Models\RiwayatPekerjaan;
use App\Models\RiwayatPendidikanFormal;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $roleTier = $user->isSuperAdmin()
            ? 'super_admin'
            : ($user->isAdminPortal() ? 'admin' : 'pegawai');

        $hour = (int) now('Asia/Jakarta')->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat Pagi',
            $hour >= 11 && $hour < 15 => 'Selamat Siang',
            $hour >= 15 && $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };

        if ($roleTier === 'pegawai') {
            return view('layouts.dashboard.index', [
                'roleTier' => $roleTier,
                'greeting' => $greeting,
                'portalData' => $this->buildPegawaiDashboard($user, $request),
            ]);
        }

        return view('layouts.dashboard.index', [
            'roleTier' => $roleTier,
            'greeting' => $greeting,
            'adminData' => $this->buildAdminDashboard($user, $roleTier === 'super_admin'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAdminDashboard(User $user, bool $isSuperAdmin): array
    {
        $scopedUnitIds = $user->scopedUnitKerjaIds();
        $isUnitLeader = is_array($scopedUnitIds);
        $canViewPayroll = $user->hasPermission('payroll.view');
        $effectiveUnitIds = $isUnitLeader ? ($scopedUnitIds ?: [-1]) : null;

        $pegawaiQuery = fn () => Pegawai::query()
            ->when($isUnitLeader, fn ($q) => $q->whereIn('unit_kerja_id', $effectiveUnitIds));

        $totalPegawai = Schema::hasTable('pegawais') ? $pegawaiQuery()->count() : 0;
        $totalUsers = Schema::hasTable('users') && ! $isUnitLeader ? User::count() : 0;
        $totalModuls = Schema::hasTable('moduls') ? Modul::where('is_active', true)->count() : 0;
        $totalUnitKerja = Schema::hasTable('unit_kerjas')
            ? ($isUnitLeader ? count($scopedUnitIds) : UnitKerja::count())
            : 0;

        $scopedUnitNames = null;
        if ($isUnitLeader && Schema::hasTable('unit_kerjas') && $scopedUnitIds !== []) {
            $activeRoleId = session('active_role_id');
            $rootIds = $user->userRoles()
                ->when($activeRoleId, fn ($q) => $q->where('role_id', $activeRoleId))
                ->pluck('unit_kerja_id')
                ->filter()
                ->unique()
                ->values();

            if ($rootIds->isEmpty() && $user->pegawai?->unit_kerja_id) {
                $rootIds = collect([$user->pegawai->unit_kerja_id]);
            }

            $rootNames = $rootIds->isNotEmpty()
                ? UnitKerja::whereIn('id', $rootIds)->orderBy('urutan')->pluck('nama')
                : UnitKerja::whereIn('id', $scopedUnitIds)->orderBy('urutan')->limit(1)->pluck('nama');

            $extraCount = max(0, count($scopedUnitIds) - $rootNames->count());
            $scopedUnitNames = $rootNames->take(2)->implode(', ')
                .($extraCount > 0 ? " (+{$extraCount} sub-unit)" : '');
        }

        $lakiCount = Schema::hasTable('pegawais') ? $pegawaiQuery()->where('jenis_kelamin', 'L')->count() : 0;
        $perempuanCount = Schema::hasTable('pegawais') ? $pegawaiQuery()->where('jenis_kelamin', 'P')->count() : 0;
        $lainGenderCount = max(0, $totalPegawai - $lakiCount - $perempuanCount);

        $hadirUnitHariIni = (Schema::hasTable('presensi_harians') && Schema::hasTable('pegawais'))
            ? PresensiHarian::whereDate('tanggal', now()->toDateString())
                ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                ->count()
            : 0;

        $pendingCuti = Schema::hasTable('pengajuan_cutis')
            ? PengajuanCuti::where('status', PengajuanCuti::STATUS_DIAJUKAN)
                ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                ->count()
            : 0;
        $pendingIzin = Schema::hasTable('pengajuan_izins')
            ? PengajuanIzin::where('status', PengajuanIzin::STATUS_DIAJUKAN)
                ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                ->count()
            : 0;
        $pendingValidasi = (Schema::hasTable('riwayat_pegawais')
                ? RiwayatPegawai::where('status', 'diajukan')
                    ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                    ->count()
                : 0)
            + (Schema::hasTable('keluarga_pegawais')
                ? KeluargaPegawai::where('status', 'diajukan')
                    ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                    ->count()
                : 0);

        // Top unit kerja distribution for chart (scoped for unit leaders)
        $unitChartLabels = [];
        $unitChartCounts = [];
        if (Schema::hasTable('pegawais') && Schema::hasTable('unit_kerjas')) {
            $unitRows = $pegawaiQuery()
                ->select('unit_kerja_id', DB::raw('COUNT(*) as total'))
                ->whereNotNull('unit_kerja_id')
                ->groupBy('unit_kerja_id')
                ->orderByDesc('total')
                ->limit(8)
                ->with('unitKerja:id,kode,nama')
                ->get();

            foreach ($unitRows as $row) {
                $unitChartLabels[] = $row->unitKerja?->kode ?: ($row->unitKerja?->nama ?: 'Lainnya');
                $unitChartCounts[] = (int) $row->total;
            }
        }

        // Latest payroll period summary (ONLY for users with payroll.view)
        $latestPeriode = null;
        $payrollSummary = ['count' => 0, 'bruto' => 0, 'potongan' => 0, 'thp' => 0];
        if ($canViewPayroll && Schema::hasTable('periode_payrolls') && Schema::hasTable('payroll_items')) {
            $latestPeriode = PeriodePayroll::query()
                ->withCount('items')
                ->orderByDesc('tahun')
                ->orderByDesc('bulan')
                ->get()
                ->first(fn ($p) => $p->items_count > 0)
                ?? PeriodePayroll::query()->orderByDesc('tahun')->orderByDesc('bulan')->first();

            if ($latestPeriode) {
                $q = PayrollItem::where('periode_payroll_id', $latestPeriode->id);
                $payrollSummary = [
                    'count' => (clone $q)->count(),
                    'bruto' => (int) (clone $q)->sum('penghasilan_bruto'),
                    'potongan' => (int) (clone $q)->sum('total_potongan'),
                    'thp' => (int) (clone $q)->sum('take_home_pay'),
                ];
            }
        }

        $recentCuti = Schema::hasTable('pengajuan_cutis')
            ? PengajuanCuti::with(['pegawai:id,nama,unit_kerja_id', 'jenisCuti:id,nama'])
                ->where('status', PengajuanCuti::STATUS_DIAJUKAN)
                ->when($isUnitLeader, fn ($q) => $q->whereHas('pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $effectiveUnitIds)))
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        $recentActivities = Schema::hasTable('activity_logs')
            ? ActivityLog::with('user:id,name')
                ->when(! $isSuperAdmin, fn ($q) => $q->where('user_id', $user->id))
                ->latest('created_at')
                ->limit(6)
                ->get()
            : collect();

        $activeRoleName = $user->activeRole()?->nama ?: ($isSuperAdmin ? 'Super Admin' : 'Admin Kepegawaian');

        return [
            'is_unit_leader' => $isUnitLeader,
            'can_view_payroll' => $canViewPayroll,
            'role_name' => $activeRoleName,
            'scoped_unit_names' => $scopedUnitNames,
            'hadir_unit_hari_ini' => $hadirUnitHariIni,
            'total_pegawai' => $totalPegawai,
            'total_users' => $totalUsers,
            'total_moduls' => $totalModuls,
            'total_unit_kerja' => $totalUnitKerja,
            'gender' => [
                'L' => $lakiCount,
                'P' => $perempuanCount,
                'other' => $lainGenderCount,
            ],
            'pending_cuti' => $pendingCuti,
            'pending_izin' => $pendingIzin,
            'pending_validasi' => $pendingValidasi,
            'total_pending' => $pendingCuti + $pendingIzin + $pendingValidasi,
            'unit_chart_labels' => $unitChartLabels,
            'unit_chart_counts' => $unitChartCounts,
            'latest_periode' => $latestPeriode,
            'payroll_summary' => $payrollSummary,
            'recent_cuti' => $recentCuti,
            'recent_activities' => $recentActivities,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPegawaiDashboard(User $user, Request $request): array
    {
        $pegawai = Schema::hasTable('pegawais')
            ? Pegawai::with(['unitKerja:id,nama', 'statusAktif:id,nama', 'hubunganKerja:id,nama', 'klasifikasiSdm:id,nama'])
                ->where('user_id', $user->id)
                ->orWhere('email_perguruan_tinggi', $user->email)
                ->first()
            : null;

        $startDate = $request->filled('tgl_mulai')
            ? Carbon::parse($request->query('tgl_mulai'))->startOfDay()
            : now()->subDays(30)->startOfDay();
        $endDate = $request->filled('tgl_selesai')
            ? Carbon::parse($request->query('tgl_selesai'))->startOfDay()
            : now()->startOfDay();
        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $hadirBulanIni = 0;
        $cutiAktif = 0;
        $izinAktif = 0;
        $slips = collect();
        $activeLoans = collect();
        $recentCuti = collect();
        $latestCuti = null;
        $presensiHariIni = null;
        $cutiDiambil = 0;
        $sisaCuti = 12;
        $riwayatPercent = 0;
        $attendanceChart = [
            'hadir' => 0,
            'cuti_izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'libur' => 0,
        ];
        $dokumens = Schema::hasTable('dokumen_internals')
            ? DokumenInternal::query()
                ->where(function ($q) use ($user, $pegawai): void {
                    $q->where('user_id', $user->id);
                    if ($pegawai) {
                        $q->orWhereHas('penerimas', fn ($pq) => $pq->where('pegawais.id', $pegawai->id));
                    }
                })
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        // Count holidays & weekends in selected range
        $holidayDates = Schema::hasTable('hari_liburs')
            ? HariLibur::whereBetween('tanggal_mulai', [$startDate->toDateString(), $endDate->toDateString()])
                ->pluck('tanggal_mulai')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->all()
            : [];

        $workingDatesInRange = [];
        $totalLiburRange = 0;
        for ($cursor = $startDate->copy(); $cursor->lte($endDate); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            if ($cursor->isWeekend() || in_array($dateStr, $holidayDates, true)) {
                $totalLiburRange++;
            } else {
                $workingDatesInRange[] = $dateStr;
            }
        }
        $attendanceChart['libur'] = $totalLiburRange;

        // Authoritative dates that have imported Excel / Mesin Finger data
        $importedMachineDates = Schema::hasTable('presensi_mesins')
            ? PresensiMesin::whereBetween('tanggal_absensi', [$startDate->toDateString(), $endDate->toDateString()])
                ->distinct()
                ->pluck('tanggal_absensi')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->flip()
                ->all()
            : [];

        if ($pegawai) {
            $hadirDates = [];
            $izinCutiDates = [];
            $sakitDates = [];
            $alpaDates = [];

            // 1. Primary authoritative source: Import Excel / Mesin Finger (presensi_mesins)
            if (Schema::hasTable('presensi_mesins')) {
                $mesinMonthDates = PresensiMesin::where('pegawai_id', $pegawai->id)
                    ->whereYear('tanggal_absensi', now('Asia/Jakarta')->year)
                    ->whereMonth('tanggal_absensi', now('Asia/Jakarta')->month)
                    ->distinct()
                    ->pluck('tanggal_absensi')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->all();

                $mesinRangeDates = PresensiMesin::where('pegawai_id', $pegawai->id)
                    ->whereBetween('tanggal_absensi', [$startDate->toDateString(), $endDate->toDateString()])
                    ->distinct()
                    ->pluck('tanggal_absensi')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->all();

                foreach ($mesinRangeDates as $d) {
                    $hadirDates[$d] = true;
                }

                $hadirBulanIni = count($mesinMonthDates);
            }

            // 2. Secondary / optional source: Manual or Online Portal (presensi_harians)
            if (Schema::hasTable('presensi_harians')) {
                $harianMonthDates = PresensiHarian::where('pegawai_id', $pegawai->id)
                    ->whereYear('tanggal', now('Asia/Jakarta')->year)
                    ->whereMonth('tanggal', now('Asia/Jakarta')->month)
                    ->pluck('tanggal')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->all();

                $hadirBulanIni = count(array_unique(array_merge(
                    isset($mesinMonthDates) ? $mesinMonthDates : [],
                    $harianMonthDates
                )));

                $presensiHariIni = PresensiHarian::where('pegawai_id', $pegawai->id)
                    ->whereDate('tanggal', now('Asia/Jakarta')->toDateString())
                    ->first();

                $harianRange = PresensiHarian::with('jenisKehadiran:id,kode,nama')
                    ->where('pegawai_id', $pegawai->id)
                    ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                    ->get();

                foreach ($harianRange as $ph) {
                    $d = $ph->tanggal?->toDateString();
                    if (! $d || isset($hadirDates[$d])) {
                        continue; // Import Excel / Mesin Finger takes priority
                    }
                    $kode = strtoupper((string) ($ph->jenisKehadiran?->kode ?? ''));
                    $nama = strtolower((string) ($ph->jenisKehadiran?->nama ?? ''));
                    if ($kode === 'S' || str_contains($nama, 'sakit')) {
                        $sakitDates[$d] = true;
                    } elseif ($kode === 'A' || str_contains($nama, 'alpa') || str_contains($nama, 'alpha')) {
                        $alpaDates[$d] = true;
                    } elseif (in_array($kode, ['I', 'C', 'CT', 'DL'], true) || str_contains($nama, 'izin') || str_contains($nama, 'cuti')) {
                        $izinCutiDates[$d] = true;
                    } else {
                        $hadirDates[$d] = true;
                    }
                }
            }

            // 3. Approved Cuti & Izin
            if (Schema::hasTable('pengajuan_cutis')) {
                $cutiAktif = PengajuanCuti::where('pegawai_id', $pegawai->id)->count();
                $recentCuti = PengajuanCuti::with('jenisCuti:id,nama')
                    ->where('pegawai_id', $pegawai->id)
                    ->latest('created_at')
                    ->limit(5)
                    ->get();
                $latestCuti = $recentCuti->first();

                $cutiDiambil = (int) PengajuanCuti::where('pegawai_id', $pegawai->id)
                    ->where('status', PengajuanCuti::STATUS_DISETUJUI)
                    ->whereYear('tanggal_mulai', now('Asia/Jakarta')->year)
                    ->sum('lama_cuti');

                $approvedCutis = PengajuanCuti::where('pegawai_id', $pegawai->id)
                    ->where('status', PengajuanCuti::STATUS_DISETUJUI)
                    ->whereDate('tanggal_mulai', '<=', $endDate->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $startDate->toDateString())
                    ->get(['tanggal_mulai', 'tanggal_selesai']);

                foreach ($approvedCutis as $c) {
                    for ($dc = $c->tanggal_mulai->copy(); $dc->lte($c->tanggal_selesai); $dc->addDay()) {
                        $ds = $dc->toDateString();
                        if ($ds >= $startDate->toDateString() && $ds <= $endDate->toDateString() && ! isset($hadirDates[$ds])) {
                            $izinCutiDates[$ds] = true;
                        }
                    }
                }
            }

            if (Schema::hasTable('jatah_cutis')) {
                $jatahTotal = (int) JatahCuti::where('pegawai_id', $pegawai->id)->sum('jumlah_cuti');
                $sisaCuti = max(0, ($jatahTotal > 0 ? $jatahTotal : 12) - $cutiDiambil);
            } else {
                $sisaCuti = max(0, 12 - $cutiDiambil);
            }

            if (Schema::hasTable('pengajuan_izins')) {
                $izinAktif = PengajuanIzin::where('pegawai_id', $pegawai->id)->count();
                $approvedIzins = PengajuanIzin::where('pegawai_id', $pegawai->id)
                    ->where('status', PengajuanIzin::STATUS_DISETUJUI)
                    ->whereDate('tanggal_mulai', '<=', $endDate->toDateString())
                    ->whereDate('tanggal_selesai', '>=', $startDate->toDateString())
                    ->get(['tanggal_mulai', 'tanggal_selesai']);

                foreach ($approvedIzins as $iz) {
                    for ($dc = $iz->tanggal_mulai->copy(); $dc->lte($iz->tanggal_selesai); $dc->addDay()) {
                        $ds = $dc->toDateString();
                        if ($ds >= $startDate->toDateString() && $ds <= $endDate->toDateString() && ! isset($hadirDates[$ds])) {
                            $izinCutiDates[$ds] = true;
                        }
                    }
                }
            }

            // Only count unrecorded working days as Alpa if Excel/Machine data was actually imported for that date
            foreach ($workingDatesInRange as $wd) {
                if (
                    isset($importedMachineDates[$wd])
                    && ! isset($hadirDates[$wd])
                    && ! isset($izinCutiDates[$wd])
                    && ! isset($sakitDates[$wd])
                ) {
                    $alpaDates[$wd] = true;
                }
            }

            $attendanceChart['hadir'] = count($hadirDates);
            $attendanceChart['cuti_izin'] = count($izinCutiDates);
            $attendanceChart['sakit'] = count($sakitDates);
            $attendanceChart['alpa'] = count($alpaDates);

            // Compute profile & riwayat completeness percentage
            $checks = [
                filled($pegawai->no_ktp),
                filled($pegawai->no_hp_utama),
                filled($pegawai->alamat_domisili),
                filled($pegawai->no_rekening),
                Schema::hasTable('keluarga_pegawais') && KeluargaPegawai::where('pegawai_id', $pegawai->id)->exists(),
                Schema::hasTable('riwayat_pendidikan_formals') && RiwayatPendidikanFormal::where('pegawai_id', $pegawai->id)->exists(),
                Schema::hasTable('riwayat_pangkats') && RiwayatPangkat::where('pegawai_id', $pegawai->id)->exists(),
                Schema::hasTable('riwayat_diklats') && RiwayatDiklat::where('pegawai_id', $pegawai->id)->exists(),
                Schema::hasTable('riwayat_pekerjaans') && RiwayatPekerjaan::where('pegawai_id', $pegawai->id)->exists(),
                filled($pegawai->photo),
            ];
            $riwayatPercent = (int) round((count(array_filter($checks)) / count($checks)) * 100);

            if (Schema::hasTable('payroll_items') && Schema::hasTable('periode_payrolls')) {
                $slips = PayrollItem::with('periode')
                    ->where('pegawai_id', $pegawai->id)
                    ->join('periode_payrolls', 'periode_payrolls.id', '=', 'payroll_items.periode_payroll_id')
                    ->orderByDesc('periode_payrolls.tahun')
                    ->orderByDesc('periode_payrolls.bulan')
                    ->select('payroll_items.*')
                    ->limit(4)
                    ->get();
            }
            if (Schema::hasTable('pinjaman_pegawais')) {
                $activeLoans = PinjamanPegawai::with('jenisPinjaman:id,nama')
                    ->where('pegawai_id', $pegawai->id)
                    ->where('status', 'aktif')
                    ->get();
            }
        }

        return [
            'pegawai' => $pegawai,
            'tgl_mulai' => $startDate->toDateString(),
            'tgl_selesai' => $endDate->toDateString(),
            'attendance_chart' => $attendanceChart,
            'presensi_hari_ini' => $presensiHariIni,
            'cuti_diambil' => $cutiDiambil,
            'sisa_cuti' => $sisaCuti,
            'latest_cuti' => $latestCuti,
            'riwayat_percent' => $riwayatPercent,
            'hadir_bulan_ini' => $hadirBulanIni,
            'total_pengajuan' => $cutiAktif + $izinAktif,
            'latest_slip' => $slips->first(),
            'slips' => $slips,
            'active_loans' => $activeLoans,
            'sisa_pinjaman_total' => (int) $activeLoans->sum('sisa_pinjaman'),
            'recent_cuti' => $recentCuti,
            'dokumens' => $dokumens,
        ];
    }
}
