<?php

namespace App\Http\Controllers;

use App\DataTables\MonitoringPresensiDataTable;
use App\Http\Requests\MonitoringPresensiFilterRequest;
use App\Models\HariLibur;
use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PresensiHarian;
use App\Models\UnitKerja;
use App\Services\PresensiMesinImportService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringPresensiController extends Controller
{
    public function index(MonitoringPresensiFilterRequest $request, MonitoringPresensiDataTable $dataTable)
    {
        $filters = $request->validated();
        $viewMode = (string) ($filters['view'] ?? 'tabel');
        $defaultDate = CarbonImmutable::parse(PresensiMesinImportService::resolveDefaultTanggal(null));
        $year = (int) ($filters['year'] ?? $defaultDate->year);
        $month = (int) ($filters['month'] ?? $defaultDate->month);
        $periodEnd = CarbonImmutable::create($year, $month, 25)->startOfDay();
        $periodStart = $periodEnd->subMonthNoOverflow();
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $statusId = $filters['status_id'] ?? null;
        $lokasi = $filters['lokasi'] ?? null;
        $pegawaiId = isset($filters['pegawai_id']) ? (int) $filters['pegawai_id'] : null;
        $scopedUnitIds = $request->user()?->scopedUnitKerjaIds();

        $dateValues = array_values(array_filter([
            DB::table('presensi_mesins')->min('tanggal_absensi'),
            DB::table('presensi_harians')->min('tanggal'),
        ]));
        $attendanceYears = array_map(static fn (string $date): int => (int) substr($date, 0, 4), $dateValues);
        $firstYear = min([$year, ...$attendanceYears]);
        $lastYear = max([$year, now('Asia/Jakarta')->year + 1, ...$attendanceYears]);
        $years = range($firstYear, $lastYear);
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $unitKerjas = UnitKerja::query()
            ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('id', $scopedUnitIds ?: [-1]))
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
        $jenisKehadirans = JenisKehadiran::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'warna']);
        $lokasis = DB::table('presensi_mesins')
            ->whereBetween('tanggal_absensi', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->whereNotNull('kantor')
            ->where('kantor', '<>', '')
            ->distinct()
            ->pluck('kantor')
            ->merge(
                DB::table('presensi_harians')
                    ->whereBetween('tanggal', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->whereNotNull('kantor')
                    ->where('kantor', '<>', '')
                    ->distinct()
                    ->pluck('kantor'),
            )
            ->unique()
            ->sort()
            ->values();

        // Calendar view (Bulanan or Tahunan 12 Bulan) — Government-style Calendar per selected employee
        if (in_array($viewMode, ['kalender', 'tahunan'], true) && ! $request->ajax()) {
            $pegawaiOptions = Pegawai::query()
                ->with('unitKerja:id,nama')
                ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('unit_kerja_id', $scopedUnitIds ?: [-1]))
                ->when(filled($unitKerjaId), fn ($q) => $q->where('unit_kerja_id', $unitKerjaId))
                ->orderBy('nama')
                ->get(['id', 'nip', 'nama', 'unit_kerja_id']);

            $selectedPegawai = $pegawaiId
                ? $pegawaiOptions->firstWhere('id', $pegawaiId)
                : null;

            if (! $selectedPegawai && $pegawaiOptions->isNotEmpty()) {
                // Prefer the first employee who has attendance in this year
                $firstActiveId = DB::table('presensi_mesins')
                    ->whereIn('pegawai_id', $pegawaiOptions->pluck('id'))
                    ->whereYear('tanggal_absensi', $year)
                    ->value('pegawai_id')
                    ?? DB::table('presensi_harians')
                        ->whereIn('pegawai_id', $pegawaiOptions->pluck('id'))
                        ->whereYear('tanggal', $year)
                        ->value('pegawai_id');

                $selectedPegawai = $firstActiveId
                    ? $pegawaiOptions->firstWhere('id', (int) $firstActiveId)
                    : $pegawaiOptions->first();
            }

            $calendarData = $this->buildEmployeeCalendarData($selectedPegawai, $month, $year, $viewMode === 'tahunan');

            return view('layouts.pages.monitoring-presensi.index', array_merge(compact(
                'viewMode',
                'year',
                'month',
                'years',
                'months',
                'periodStart',
                'periodEnd',
                'unitKerjaId',
                'statusId',
                'lokasi',
                'unitKerjas',
                'jenisKehadirans',
                'lokasis',
                'pegawaiOptions',
                'selectedPegawai',
            ), $calendarData));
        }

        $dataTable->forPeriod($periodStart, $periodEnd);

        return $dataTable->render('layouts.pages.monitoring-presensi.index', compact(
            'viewMode',
            'year',
            'month',
            'years',
            'months',
            'periodStart',
            'periodEnd',
            'unitKerjaId',
            'statusId',
            'lokasi',
            'unitKerjas',
            'jenisKehadirans',
            'lokasis',
        ));
    }

    /**
     * @return array{
     *     byDate: array<string, PresensiHarian>,
     *     holidayMap: array<string, array{kategori: string, nama: string}>,
     *     holidayList: \Illuminate\Support\Collection<int, HariLibur>,
     *     leaveMap: array<string, array{type: string, label: string}>,
     *     summary: array{hadir: int, belum_pulang: int, cuti_izin: int, alpa: int}
     * }
     */
    private function buildEmployeeCalendarData(?Pegawai $pegawai, int $bulan, int $tahun, bool $isYearly): array
    {
        $byDate = [];
        $pegawaiIds = $pegawai ? [$pegawai->id] : [];

        if ($pegawaiIds !== [] && Schema::hasTable('presensi_harians')) {
            $manualRows = PresensiHarian::query()
                ->with('jenisKehadiran:id,kode,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal', $tahun)
                ->when(! $isYearly, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->orderByDesc('tanggal')
                ->get();

            foreach ($manualRows as $row) {
                $dateKey = $row->tanggal?->format('Y-m-d');
                if ($dateKey && ! isset($byDate[$dateKey])) {
                    $byDate[$dateKey] = $row;
                }
            }
        }

        if ($pegawaiIds !== [] && Schema::hasTable('presensi_mesins')) {
            $fingerRows = DB::table('presensi_mesins')
                ->select('tanggal_absensi')
                ->selectRaw('MIN(jam_absensi) AS jam_datang')
                ->selectRaw('CASE WHEN COUNT(*) > 1 AND MAX(jam_absensi) <> MIN(jam_absensi) THEN MAX(jam_absensi) END AS jam_pulang')
                ->selectRaw('MAX(verifikasi) AS verifikasi')
                ->selectRaw('MAX(kantor) AS kantor')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal_absensi', $tahun)
                ->when(! $isYearly, fn ($q) => $q->whereMonth('tanggal_absensi', $bulan))
                ->groupBy('tanggal_absensi')
                ->orderByDesc('tanggal_absensi')
                ->get();

            foreach ($fingerRows as $f) {
                $dateKey = substr((string) $f->tanggal_absensi, 0, 10);
                if (isset($byDate[$dateKey])) {
                    continue;
                }

                $entry = new PresensiHarian;
                $entry->tanggal = Carbon::parse($dateKey);
                $entry->jam_datang = $f->jam_datang ? substr((string) $f->jam_datang, 0, 5) : null;
                $entry->jam_pulang = $f->jam_pulang ? substr((string) $f->jam_pulang, 0, 5) : null;
                $entry->verifikasi = $f->verifikasi ?: null;
                $entry->keterangan = $f->verifikasi ? "Mesin Finger • {$f->verifikasi}" : 'Mesin Finger';
                $byDate[$dateKey] = $entry;
            }
        }

        $rangeStart = $isYearly
            ? Carbon::create($tahun, 1, 1)->startOfDay()
            : Carbon::create($tahun, $bulan, 1)->startOfDay();
        $rangeEnd = $isYearly
            ? Carbon::create($tahun, 12, 31)->endOfDay()
            : (clone $rangeStart)->endOfMonth();

        SettingKalenderController::ensureNationalHolidaysForYear($tahun);

        $holidayMap = [];
        $holidayList = collect();
        if (Schema::hasTable('hari_liburs')) {
            $hasKategori = Schema::hasColumn('hari_liburs', 'kategori');
            $cols = $hasKategori
                ? ['id', 'nama', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']
                : ['id', 'nama', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'];

            $holidays = HariLibur::query()
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->where(function ($q) use ($rangeStart): void {
                    $q->whereNull('tanggal_selesai')
                        ->orWhereDate('tanggal_selesai', '>=', $rangeStart->toDateString());
                })
                ->orderBy('tanggal_mulai')
                ->get($cols);

            $holidayList = $holidays;
            foreach ($holidays as $h) {
                $kat = $hasKategori ? ($h->kategori ?: 'nasional') : 'nasional';
                $s = Carbon::parse($h->tanggal_mulai)->max($rangeStart);
                $e = Carbon::parse($h->tanggal_selesai ?? $h->tanggal_mulai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $ds = $d->toDateString();
                    if (! isset($holidayMap[$ds]) || $kat === 'nasional') {
                        $holidayMap[$ds] = [
                            'kategori' => $kat,
                            'nama' => $h->nama ?: 'Hari Libur',
                        ];
                    }
                }
            }
        }

        $leaveMap = [];
        if ($pegawaiIds !== [] && Schema::hasTable('pengajuan_cutis')) {
            $cutis = PengajuanCuti::query()
                ->with('jenisCuti:id,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', 'disetujui')
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();

            foreach ($cutis as $c) {
                $s = Carbon::parse($c->tanggal_mulai)->max($rangeStart);
                $e = Carbon::parse($c->tanggal_selesai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $leaveMap[$d->toDateString()] = [
                        'type' => 'cuti',
                        'label' => $c->jenisCuti?->nama ?: 'Cuti Disetujui',
                    ];
                }
            }
        }

        if ($pegawaiIds !== [] && Schema::hasTable('pengajuan_izins')) {
            $izins = PengajuanIzin::query()
                ->with('jenisIzin:id,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', 'disetujui')
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();

            foreach ($izins as $iz) {
                $s = Carbon::parse($iz->tanggal_mulai)->max($rangeStart);
                $e = Carbon::parse($iz->tanggal_selesai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    if (! isset($leaveMap[$d->toDateString()])) {
                        $leaveMap[$d->toDateString()] = [
                            'type' => 'izin',
                            'label' => $iz->jenisIzin?->nama ?: 'Izin Disetujui',
                        ];
                    }
                }
            }
        }

        $todayStr = now('Asia/Jakarta')->toDateString();
        $summary = ['hadir' => 0, 'belum_pulang' => 0, 'cuti_izin' => 0, 'alpa' => 0];
        for ($d = $rangeStart->copy(); $d->lte($rangeEnd); $d->addDay()) {
            $ds = $d->toDateString();
            $rec = $byDate[$ds] ?? null;
            if ($rec) {
                $in = $rec->jam_datang ? substr((string) $rec->jam_datang, 0, 5) : '-';
                $out = $rec->jam_pulang ? substr((string) $rec->jam_pulang, 0, 5) : '-';
                if ($in !== '-' && $out !== '-') {
                    $summary['hadir']++;
                } else {
                    $summary['belum_pulang']++;
                }
            } elseif (isset($leaveMap[$ds])) {
                $summary['cuti_izin']++;
            } elseif (! $d->isWeekend() && ! isset($holidayMap[$ds]) && $ds < $todayStr) {
                $summary['alpa']++;
            }
        }

        return [
            'byDate' => $byDate,
            'holidayMap' => $holidayMap,
            'holidayList' => $holidayList,
            'leaveMap' => $leaveMap,
            'summary' => $summary,
        ];
    }
}
