<?php

namespace App\Http\Controllers;

use App\DataTables\ShiftKerjaDataTable;
use App\Http\Requests\ShiftKerjaBulkDestroyRequest;
use App\Http\Requests\ShiftKerjaRequest;
use App\Models\ActivityLog;
use App\Models\JamKerja;
use App\Models\ShiftKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShiftKerjaController extends Controller
{
    private const WEEKDAYS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public function index(ShiftKerjaDataTable $dataTable)
    {
        $total = ShiftKerja::count();

        return $dataTable->render('layouts.pages.shift-kerja.index', compact('total'));
    }

    public function create(): View
    {
        return $this->formView(new ShiftKerja, false, false);
    }

    public function store(ShiftKerjaRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['nama'] = trim($attributes['nama']);
        $shiftKerja = ShiftKerja::create($attributes);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Shift Kerja',
            "Menambahkan shift {$shiftKerja->nama}.",
            'success',
        );

        return redirect()
            ->route('shift-kerja.index')
            ->with('success', 'Shift kerja berhasil ditambahkan.');
    }

    public function show(ShiftKerja $shiftKerja): View
    {
        return $this->formView($shiftKerja, true, true);
    }

    public function edit(ShiftKerja $shiftKerja): View
    {
        return $this->formView($shiftKerja, true, false);
    }

    public function update(ShiftKerjaRequest $request, ShiftKerja $shiftKerja): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['nama'] = trim($attributes['nama']);
        $shiftKerja->update($attributes);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Shift Kerja',
            "Memperbarui shift {$shiftKerja->nama}.",
            'info',
        );

        return redirect()
            ->route('shift-kerja.index')
            ->with('success', 'Shift kerja berhasil diperbarui.');
    }

    public function destroy(ShiftKerja $shiftKerja): RedirectResponse
    {
        $name = $shiftKerja->nama;
        $shiftKerja->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Shift Kerja',
            "Menghapus shift {$name}.",
            'warning',
        );

        return redirect()
            ->route('shift-kerja.index')
            ->with('success', "Shift kerja {$name} berhasil dihapus.");
    }

    public function bulkDestroy(ShiftKerjaBulkDestroyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $count = ShiftKerja::query()
            ->whereKey($validated['ids'])
            ->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Shift Kerja',
            "Menghapus {$count} shift kerja.",
            'warning',
        );

        return redirect()
            ->route('shift-kerja.index')
            ->with('success', "{$count} shift kerja berhasil dihapus.");
    }

    private function formView(ShiftKerja $shiftKerja, bool $isEdit, bool $isReadOnly): View
    {
        $jamKerjas = JamKerja::query()
            ->orderBy('jam_datang')
            ->orderBy('nama')
            ->get(['id', 'nama', 'jam_datang', 'jam_pulang']);
        $weekdays = self::WEEKDAYS;
        $leftWeekdays = array_slice($weekdays, 0, 3, true);
        $rightWeekdays = array_slice($weekdays, 3, 4, true);

        return view('layouts.pages.shift-kerja.form', compact(
            'shiftKerja',
            'jamKerjas',
            'weekdays',
            'leftWeekdays',
            'rightWeekdays',
            'isEdit',
            'isReadOnly',
        ));
    }
}
