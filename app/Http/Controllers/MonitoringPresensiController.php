<?php

namespace App\Http\Controllers;

use App\DataTables\MonitoringPresensiDataTable;
use App\Http\Requests\MonitoringPresensiFilterRequest;
use App\Models\JenisKehadiran;
use App\Models\UnitKerja;
use App\Services\PresensiMesinImportService;
use Illuminate\Support\Facades\DB;

class MonitoringPresensiController extends Controller
{
    public function index(MonitoringPresensiFilterRequest $request, MonitoringPresensiDataTable $dataTable)
    {
        $filters = $request->validated();
        $tanggal = PresensiMesinImportService::resolveDefaultTanggal($filters['tanggal'] ?? null);
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $statusId = $filters['status_id'] ?? null;
        $lokasi = $filters['lokasi'] ?? null;
        $scopedUnitIds = $request->user()?->scopedUnitKerjaIds();
        $unitKerjas = UnitKerja::query()
            ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('id', $scopedUnitIds ?: [-1]))
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
        $jenisKehadirans = JenisKehadiran::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'warna']);
        $lokasis = DB::table('presensi_mesins')
            ->whereDate('tanggal_absensi', $tanggal)
            ->whereNotNull('kantor')
            ->where('kantor', '<>', '')
            ->distinct()
            ->pluck('kantor')
            ->merge(
                DB::table('presensi_harians')
                    ->where('tanggal', $tanggal)
                    ->whereNotNull('kantor')
                    ->where('kantor', '<>', '')
                    ->distinct()
                    ->pluck('kantor'),
            )
            ->unique()
            ->sort()
            ->values();

        return $dataTable->render('layouts.pages.monitoring-presensi.index', compact(
            'tanggal',
            'unitKerjaId',
            'statusId',
            'lokasi',
            'unitKerjas',
            'jenisKehadirans',
            'lokasis',
        ));
    }
}
