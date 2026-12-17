<?php

namespace App\Http\Controllers;

use App\DataTables\MonitoringPresensiDataTable;
use App\Http\Requests\MonitoringPresensiFilterRequest;
use App\Models\JenisKehadiran;
use App\Models\UnitKerja;
use App\Services\PresensiMesinImportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MonitoringPresensiController extends Controller
{
    public function index(MonitoringPresensiFilterRequest $request, MonitoringPresensiDataTable $dataTable)
    {
        $filters = $request->validated();
        $defaultDate = CarbonImmutable::parse(PresensiMesinImportService::resolveDefaultTanggal(null));
        $year = (int) ($filters['year'] ?? $defaultDate->year);
        $month = (int) ($filters['month'] ?? $defaultDate->month);
        $periodEnd = CarbonImmutable::create($year, $month, 25)->startOfDay();
        $periodStart = $periodEnd->subMonthNoOverflow();
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $statusId = $filters['status_id'] ?? null;
        $lokasi = $filters['lokasi'] ?? null;
        $scopedUnitIds = $request->user()?->scopedUnitKerjaIds();
        $dateValues = array_values(array_filter([
            DB::table('presensi_mesins')->min('tanggal_absensi'),
            DB::table('presensi_harians')->min('tanggal'),
        ]));
        $attendanceYears = array_map(static fn (string $date): int => (int) substr($date, 0, 4), $dateValues);
        $firstYear = min([$year, ...$attendanceYears]);
        $lastYear = max([$year, now('Asia/Jakarta')->year, ...$attendanceYears]);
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

        $dataTable->forPeriod($periodStart, $periodEnd);

        return $dataTable->render('layouts.pages.monitoring-presensi.index', compact(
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
}
