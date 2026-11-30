<?php

namespace App\Http\Controllers;

use App\DataTables\PeriodeCutiDataTable;
use App\Http\Requests\PeriodeCutiRequest;
use App\Models\ActivityLog;
use App\Models\PeriodeCuti;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class PeriodeCutiController extends Controller
{
    public function index(PeriodeCutiDataTable $dataTable): JsonResponse|View
    {
        return $dataTable->render('layouts.pages.periode-cuti.index', [
            'total' => PeriodeCuti::count(),
        ]);
    }

    public function store(PeriodeCutiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['nama'] = trim($validated['nama']);
        $periodeCuti = PeriodeCuti::create($validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Periode Cuti',
            "Menambahkan {$periodeCuti->kode} - {$periodeCuti->nama}.",
            'success',
        );

        return redirect()
            ->route('periode-cuti.index')
            ->with('success', 'Periode cuti berhasil ditambahkan.');
    }

    public function update(PeriodeCutiRequest $request, PeriodeCuti $periodeCuti): RedirectResponse
    {
        $validated = $request->validated();
        $validated['nama'] = trim($validated['nama']);
        $periodeCuti->update($validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Periode Cuti',
            "Memperbarui {$periodeCuti->kode} - {$periodeCuti->nama}.",
            'info',
        );

        return redirect()
            ->route('periode-cuti.index')
            ->with('success', 'Periode cuti berhasil diperbarui.');
    }

    public function destroy(PeriodeCuti $periodeCuti): RedirectResponse
    {
        $label = "{$periodeCuti->kode} - {$periodeCuti->nama}";
        $periodeCuti->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Periode Cuti',
            "Menghapus {$label}.",
            'warning',
        );

        return redirect()
            ->route('periode-cuti.index')
            ->with('success', "Periode cuti ({$label}) berhasil dihapus.");
    }
}
