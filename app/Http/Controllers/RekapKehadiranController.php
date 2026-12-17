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
        $scopedUnitIds = $request->user()?->scopedUnitKerjaIds();
        $unitKerjas = UnitKerja::query()
            ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('id', $scopedUnitIds ?: [-1]))
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        return $dataTable->render('layouts.pages.rekap-kehadiran.index', compact(
            'tanggalAwal',
            'tanggalAkhir',
            'unitKerjaId',
            'unitKerjas',
        ));
    }
}
