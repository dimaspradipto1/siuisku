<?php

namespace App\Http\Controllers;

use App\DataTables\RiwayatPenghargaanDataTable;
use App\Http\Requests\RiwayatPenghargaanRequest;
use App\Models\ActivityLog;
use App\Models\JenisPenghargaan;
use App\Models\KlasifikasiSdm;
use App\Models\Pegawai;
use App\Models\RiwayatPenghargaan;
use App\Models\UnitKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class RiwayatPenghargaanController extends Controller
{
    public function index(RiwayatPenghargaanDataTable $dataTable): View|JsonResponse
    {
        $user = Auth::user();
        $canCreate = $user->hasPermission('pegawai.create');
        $dataTable->setAccess(
            $user->hasPermission('pegawai.update'),
            $user->hasPermission('pegawai.delete'),
        );
        $unitKerjas = UnitKerja::query()->orderBy('nama')->get(['id', 'kode', 'nama']);
        $klasifikasiSdms = KlasifikasiSdm::query()->orderBy('nama')->get(['id', 'nama']);
        $jenisPenghargaans = JenisPenghargaan::query()->orderBy('nama')->get(['id', 'nama']);

        return $dataTable->render('layouts.pages.riwayat-penghargaan.index', [
            'unitKerjas' => $unitKerjas,
            'klasifikasiSdms' => $klasifikasiSdms,
            'jenisPenghargaans' => $jenisPenghargaans,
            'selectedUnitId' => request()->integer('unit_kerja_id') ?: null,
            'selectedKlasifikasiId' => request()->integer('klasifikasi_sdm_id') ?: null,
            'selectedJenisId' => request()->integer('jenis_penghargaan_id') ?: null,
            'canCreate' => $canCreate,
        ]);
    }

    public function create(): View
    {
        return view('layouts.pages.riwayat-penghargaan.form', $this->formData(new RiwayatPenghargaan));
    }

    public function store(RiwayatPenghargaanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->findOrFail($validated['pegawai_id']);

        if ($request->hasFile('file_penghargaan')) {
            $validated['file_penghargaan'] = $request->file('file_penghargaan')->store('penghargaan', 'public');
        }

        $riwayatPenghargaan = RiwayatPenghargaan::create($validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Riwayat Penghargaan',
            "Menambahkan {$riwayatPenghargaan->nama_penghargaan} untuk {$pegawai->nama} ({$pegawai->nip}).",
            'success',
        );

        return redirect()
            ->route('riwayat-penghargaan.index')
            ->with('success', 'Penghargaan berhasil ditambahkan.');
    }

    public function edit(RiwayatPenghargaan $riwayatPenghargaan): View
    {
        return view(
            'layouts.pages.riwayat-penghargaan.form',
            $this->formData($riwayatPenghargaan),
        );
    }

    public function update(
        RiwayatPenghargaanRequest $request,
        RiwayatPenghargaan $riwayatPenghargaan,
    ): RedirectResponse {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->findOrFail($validated['pegawai_id']);
        $previousFile = $riwayatPenghargaan->file_penghargaan;

        if ($request->hasFile('file_penghargaan')) {
            $validated['file_penghargaan'] = $request->file('file_penghargaan')->store('penghargaan', 'public');
        } else {
            unset($validated['file_penghargaan']);
        }

        $riwayatPenghargaan->update($validated);

        if ($request->hasFile('file_penghargaan') && $previousFile !== null) {
            Storage::disk('public')->delete($previousFile);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Riwayat Penghargaan',
            "Memperbarui {$riwayatPenghargaan->nama_penghargaan} untuk {$pegawai->nama} ({$pegawai->nip}).",
            'info',
        );

        return redirect()
            ->route('riwayat-penghargaan.index')
            ->with('success', 'Penghargaan berhasil diperbarui.');
    }

    public function destroy(RiwayatPenghargaan $riwayatPenghargaan): RedirectResponse
    {
        $label = $riwayatPenghargaan->nama_penghargaan;
        $file = $riwayatPenghargaan->file_penghargaan;
        $riwayatPenghargaan->delete();

        if ($file !== null) {
            Storage::disk('public')->delete($file);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Riwayat Penghargaan',
            "Menghapus {$label}.",
            'warning',
        );

        return redirect()
            ->route('riwayat-penghargaan.index')
            ->with('success', 'Penghargaan berhasil dihapus.');
    }

    /**
     * @return array{
     *     riwayatPenghargaan: RiwayatPenghargaan,
     *     pegawaiOptions: Collection<int, Pegawai>,
     *     jenisPenghargaans: Collection<int, JenisPenghargaan>,
     *     isEditing: bool
     * }
     */
    private function formData(RiwayatPenghargaan $riwayatPenghargaan): array
    {
        return [
            'riwayatPenghargaan' => $riwayatPenghargaan,
            'pegawaiOptions' => Pegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama']),
            'jenisPenghargaans' => JenisPenghargaan::query()->orderBy('nama')->get(['id', 'nama']),
            'isEditing' => $riwayatPenghargaan->exists,
        ];
    }
}
