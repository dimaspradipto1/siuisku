<?php

namespace App\Http\Controllers;

use App\DataTables\RiwayatPelanggaranDataTable;
use App\Http\Requests\RiwayatPelanggaranRequest;
use App\Models\ActivityLog;
use App\Models\JenisPelanggaran;
use App\Models\KlasifikasiSdm;
use App\Models\Pegawai;
use App\Models\RiwayatPelanggaran;
use App\Models\UnitKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class RiwayatPelanggaranController extends Controller
{
    public function index(RiwayatPelanggaranDataTable $dataTable): View|JsonResponse
    {
        $user = Auth::user();
        $dataTable->setAccess(
            $user->hasPermission('pegawai.update'),
            $user->hasPermission('pegawai.delete'),
        );

        return $dataTable->render('layouts.pages.riwayat-pelanggaran.index', [
            'unitKerjas' => UnitKerja::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'klasifikasiSdms' => KlasifikasiSdm::query()->orderBy('nama')->get(['id', 'nama']),
            'jenisPelanggarans' => JenisPelanggaran::query()->orderBy('nama')->get(['id', 'nama']),
            'selectedUnitId' => request()->integer('unit_kerja_id') ?: null,
            'selectedKlasifikasiId' => request()->integer('klasifikasi_sdm_id') ?: null,
            'selectedJenisId' => request()->integer('jenis_pelanggaran_id') ?: null,
            'canCreate' => $user->hasPermission('pegawai.create'),
        ]);
    }

    public function create(): View
    {
        return view('layouts.pages.riwayat-pelanggaran.form', $this->formData(new RiwayatPelanggaran));
    }

    public function store(RiwayatPelanggaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->findOrFail($validated['pegawai_id']);

        if ($request->hasFile('file_pelanggaran')) {
            $validated['file_pelanggaran'] = $request->file('file_pelanggaran')->store('pelanggaran', 'public');
        }

        $riwayatPelanggaran = RiwayatPelanggaran::create($validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Riwayat Pelanggaran',
            "Menambahkan {$riwayatPelanggaran->jenisPelanggaran->nama} untuk {$pegawai->nama} ({$pegawai->nip}).",
            'warning',
        );

        return redirect()
            ->route('riwayat-pelanggaran.index')
            ->with('success', 'Pelanggaran berhasil ditambahkan.');
    }

    public function edit(RiwayatPelanggaran $riwayatPelanggaran): View
    {
        return view(
            'layouts.pages.riwayat-pelanggaran.form',
            $this->formData($riwayatPelanggaran),
        );
    }

    public function update(
        RiwayatPelanggaranRequest $request,
        RiwayatPelanggaran $riwayatPelanggaran,
    ): RedirectResponse {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->findOrFail($validated['pegawai_id']);
        $previousFile = $riwayatPelanggaran->file_pelanggaran;

        if ($request->hasFile('file_pelanggaran')) {
            $validated['file_pelanggaran'] = $request->file('file_pelanggaran')->store('pelanggaran', 'public');
        } else {
            unset($validated['file_pelanggaran']);
        }

        $riwayatPelanggaran->update($validated);

        if ($request->hasFile('file_pelanggaran') && $previousFile !== null) {
            Storage::disk('public')->delete($previousFile);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Riwayat Pelanggaran',
            "Memperbarui {$riwayatPelanggaran->jenisPelanggaran->nama} untuk {$pegawai->nama} ({$pegawai->nip}).",
            'info',
        );

        return redirect()
            ->route('riwayat-pelanggaran.index')
            ->with('success', 'Pelanggaran berhasil diperbarui.');
    }

    public function destroy(RiwayatPelanggaran $riwayatPelanggaran): RedirectResponse
    {
        $label = $riwayatPelanggaran->jenisPelanggaran->nama;
        $file = $riwayatPelanggaran->file_pelanggaran;
        $riwayatPelanggaran->delete();

        if ($file !== null) {
            Storage::disk('public')->delete($file);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Riwayat Pelanggaran',
            "Menghapus riwayat {$label}.",
            'warning',
        );

        return redirect()
            ->route('riwayat-pelanggaran.index')
            ->with('success', 'Pelanggaran berhasil dihapus.');
    }

    /**
     * @return array{
     *     riwayatPelanggaran: RiwayatPelanggaran,
     *     pegawaiOptions: Collection<int, Pegawai>,
     *     jenisPelanggarans: Collection<int, JenisPelanggaran>,
     *     isEditing: bool
     * }
     */
    private function formData(RiwayatPelanggaran $riwayatPelanggaran): array
    {
        return [
            'riwayatPelanggaran' => $riwayatPelanggaran,
            'pegawaiOptions' => Pegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama']),
            'jenisPelanggarans' => JenisPelanggaran::query()->orderBy('nama')->get(['id', 'nama']),
            'isEditing' => $riwayatPelanggaran->exists,
        ];
    }
}
