<?php

namespace App\Http\Controllers;

use App\DataTables\PengajuanIzinDataTable;
use App\Http\Requests\CancelPengajuanIzinRequest;
use App\Http\Requests\ReviewPengajuanIzinRequest;
use App\Http\Requests\StorePengajuanIzinRequest;
use App\Models\ActivityLog;
use App\Models\JenisIzin;
use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Models\UnitKerja;
use App\Services\PengajuanIzinService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PengajuanIzinController extends Controller
{
    public function index(PengajuanIzinDataTable $dataTable): JsonResponse|View
    {
        $user = Auth::user();
        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
        $canReview = $user->hasPermission('cuti.approve');
        $canCreate = $user->hasPermission('cuti.create');
        $scopedUnitIds = $canReview ? $user->scopedUnitKerjaIds() : null;
        $pegawaiOptions = $canReview
            ? Pegawai::query()
                ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('unit_kerja_id', $scopedUnitIds ?: [-1]))
                ->orderBy('nama')
                ->get(['id', 'nip', 'nama'])
            : collect();
        $unitKerjas = UnitKerja::query()
            ->when(is_array($scopedUnitIds), fn ($q) => $q->whereIn('id', $scopedUnitIds ?: [-1]))
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
        $jenisIzins = JenisIzin::query()->orderBy('nama')->get([
            'id',
            'kode',
            'nama',
            'maksimal_hari',
            'potong_cuti',
        ]);

        $requestedUnitId = request()->integer('unit_kerja_id');
        $requestedJenisId = request()->integer('jenis_izin_id');
        $requestedStatus = request()->query('status');

        $selectedUnitId = $unitKerjas->contains('id', $requestedUnitId) ? $requestedUnitId : null;
        $selectedJenisId = $jenisIzins->contains('id', $requestedJenisId) ? $requestedJenisId : null;
        $selectedStatus = is_string($requestedStatus) && array_key_exists($requestedStatus, PengajuanIzin::STATUSES)
            ? $requestedStatus
            : '';

        $dataTable->setAccess($canReview, $canCreate && $pegawai !== null);

        return $dataTable->render('layouts.pages.pengajuan-izin.index', [
            'unitKerjas' => $unitKerjas,
            'jenisIzins' => $jenisIzins,
            'selectedUnitId' => $selectedUnitId,
            'selectedJenisId' => $selectedJenisId,
            'selectedStatus' => $selectedStatus,
            'canReview' => $canReview,
            'canCreate' => $canCreate,
            'canCancelOwn' => $canCreate && $pegawai !== null,
            'canSubmit' => $canCreate
                && $jenisIzins->isNotEmpty()
                && ($canReview ? $pegawaiOptions->isNotEmpty() : $pegawai !== null),
            'pegawai' => $pegawai,
            'pegawaiOptions' => $pegawaiOptions,
        ]);
    }

    public function store(
        StorePengajuanIzinRequest $request,
        PengajuanIzinService $pengajuanIzinService,
    ): RedirectResponse {
        $validated = $request->validated();
        $pegawai = $request->user()->hasPermission('cuti.approve')
            ? Pegawai::query()->findOrFail((int) $validated['pegawai_id'])
            : Pegawai::query()->where('user_id', $request->user()->id)->first();

        if ($pegawai === null) {
            throw ValidationException::withMessages([
                'pegawai' => 'Akun ini belum terhubung dengan data pegawai.',
            ]);
        }

        unset($validated['pegawai_id']);
        $pengajuan = $pengajuanIzinService->submit($pegawai, $validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Mengajukan Izin',
            "Mengajukan {$pengajuan->jenisIzin->nama} untuk {$pegawai->nama} ({$pegawai->nip}) selama {$pengajuan->lama_izin} hari kalender.",
            'info',
        );

        return redirect()
            ->route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN])
            ->with('success', 'Permohonan izin berhasil dikirim.');
    }

    public function review(
        ReviewPengajuanIzinRequest $request,
        PengajuanIzinService $pengajuanIzinService,
    ): RedirectResponse {
        $validated = $request->validated();
        $selectedIds = array_map('intval', $validated['selected_ids']);
        $note = isset($validated['catatan_validasi']) ? trim($validated['catatan_validasi']) : null;
        $count = $pengajuanIzinService->review(
            $selectedIds,
            $validated['action'],
            $note ?: null,
            $request->user(),
            $validated['signature_data'] ?? null,
            (bool) ($validated['save_signature'] ?? false),
        );
        $statusLabel = PengajuanIzin::STATUSES[$validated['action']];
        $actionLabel = match ($validated['action']) {
            PengajuanIzin::STATUS_DISETUJUI => 'Menyetujui',
            PengajuanIzin::STATUS_DITOLAK => 'Menolak',
            PengajuanIzin::STATUS_DIBATALKAN => 'Membatalkan',
        };

        ActivityLog::record(
            Auth::user(),
            'system',
            "{$actionLabel} Permohonan Izin",
            "Memproses {$count} permohonan izin menjadi status {$statusLabel}.",
            $validated['action'] === PengajuanIzin::STATUS_DISETUJUI ? 'success' : 'warning',
        );

        return redirect()
            ->route('pengajuan-izin.index', $this->validatedFilters($validated))
            ->with('success', "{$count} permohonan izin berhasil diproses menjadi {$statusLabel}.");
    }

    public function cancel(
        CancelPengajuanIzinRequest $request,
        PengajuanIzinService $pengajuanIzinService,
    ): RedirectResponse {
        $pegawai = Pegawai::query()->where('user_id', $request->user()->id)->firstOrFail();
        $validated = $request->validated();
        $count = $pengajuanIzinService->cancelOwn(
            array_map('intval', $validated['selected_ids']),
            $pegawai,
        );

        ActivityLog::record(
            Auth::user(),
            'system',
            'Membatalkan Permohonan Izin',
            "Membatalkan {$count} permohonan izin yang masih diajukan.",
            'warning',
        );

        return redirect()
            ->route('pengajuan-izin.index', $this->validatedFilters($validated))
            ->with('success', "{$count} permohonan izin berhasil dibatalkan.");
    }

    public function destroy(\Illuminate\Http\Request $request, PengajuanIzin $pengajuanIzin): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menghapus data permohonan izin.');

        $pengajuanIzin->load(['pegawai', 'jenisIzin']);
        $nama = $pengajuanIzin->pegawai?->nama ?: 'Pegawai';
        $jenis = $pengajuanIzin->jenisIzin?->nama ?: 'Izin';

        $pengajuanIzin->approvalLogs()->delete();
        $pengajuanIzin->delete();

        \App\Services\HeaderNotificationService::invalidateCache();

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus Permohonan Izin (Super Admin)',
            "Menghapus permanen permohonan {$jenis} milik {$nama} ({$pengajuanIzin->lama_izin} hari).",
            'warning',
        );

        return redirect()
            ->back()
            ->with('success', "Permohonan izin ({$jenis} — {$nama}) berhasil dihapus permanen.");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, int|string>
     */
    private function validatedFilters(array $validated): array
    {
        $status = array_key_exists('status_filter', $validated)
            ? ($validated['status_filter'] ?? '')
            : PengajuanIzin::STATUS_DIAJUKAN;

        return array_filter([
            'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
            'jenis_izin_id' => $validated['jenis_izin_id'] ?? null,
            'status' => $status,
        ], fn (mixed $value): bool => $value !== null);
    }
}
