<?php

namespace App\Http\Controllers;

use App\DataTables\RekapKehadiranDataTable;
use App\Http\Requests\RekapKehadiranFilterRequest;
use App\Models\UnitKerja;

class RekapKehadiranController extends Controller
{
    public function index(RekapKehadiranFilterRequest $request, RekapKehadiranDataTable $dataTable)
    {
        $filters = $request->validated();
        $tanggalAwal = $filters['tanggal_awal'];
        $tanggalAkhir = $filters['tanggal_akhir'];
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $unitKerjas = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'kode', 'nama']);

        return $dataTable->render('layouts.pages.rekap-kehadiran.index', compact(
            'tanggalAwal',
            'tanggalAkhir',
            'unitKerjaId',
            'unitKerjas',
        ));
    }
}
