<?php

namespace App\Http\Controllers;

use App\DataTables\MonitoringKegiatanDataTable;
use App\Http\Requests\MonitoringKegiatanFilterRequest;
use App\Models\JenisKehadiran;
use App\Models\UnitKerja;

class MonitoringKegiatanController extends Controller
{
    public function index(MonitoringKegiatanFilterRequest $request, MonitoringKegiatanDataTable $dataTable)
    {
        $filters = $request->validated();
        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $statusId = $filters['status_id'] ?? null;
        $unitKerjas = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'kode', 'nama']);
        $jenisKehadirans = JenisKehadiran::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'warna']);

        return $dataTable->render('layouts.pages.monitoring-kegiatan.index', compact(
            'tanggal',
            'unitKerjaId',
            'statusId',
            'unitKerjas',
            'jenisKehadirans',
        ));
    }
}
