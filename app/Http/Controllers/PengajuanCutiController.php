<?php

namespace App\Http\Controllers;

use App\DataTables\PengajuanCutiDataTable;
use App\Http\Requests\ReviewPengajuanCutiRequest;
use App\Http\Requests\StorePengajuanCutiRequest;
use App\Models\ActivityLog;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PeriodeCuti;
use App\Models\UnitKerja;
use App\Services\PengajuanCutiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PengajuanCutiController extends Controller
{
    public function index(PengajuanCutiDataTable $dataTable): JsonResponse|View
    {
        $user = Auth::user();
        $canReview = $user->hasPermission('cuti.approve');
        $canCreate = $user->hasPermission('cuti.create');
        $scopedUnitIds = $canReview ? $user->scopedUnitKerjaIds() : null;
        $pegawai = Pegawai::query()->where('user_id', $user->id)->first();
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
        $periodeCutis = PeriodeCuti::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get(['id', 'kode', 'nama', 'tanggal_mulai', 'tanggal_selesai']);
        $jenisCutis = JenisCuti::query()->orderBy('nama')->get(['id', 'nama', 'standar_cuti']);

        $requestedUnitId = request()->integer('unit_kerja_id');
        $requestedPeriodId = request()->integer('periode_cuti_id');
        $requestedStatus = request()->query('status');

        $selectedUnitId = $unitKerjas->contains('id', $requestedUnitId) ? $requestedUnitId : null;
        $selectedPeriodId = $periodeCutis->contains('id', $requestedPeriodId)
            ? $requestedPeriodId
            : $periodeCutis->first()?->id;
        $selectedStatus = is_string($requestedStatus) && array_key_exists($requestedStatus, PengajuanCuti::STATUSES)
            ? $requestedStatus
            : '';

        $dataTable->setReviewAccess($canReview);

        return $dataTable->render('layouts.pages.pengajuan-cuti.index', [
            'unitKerjas' => $unitKerjas,
            'periodeCutis' => $periodeCutis,
            'jenisCutis' => $jenisCutis,
            'selectedUnitId' => $selectedUnitId,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedStatus' => $selectedStatus,
            'canReview' => $canReview,
            'canCreate' => $canCreate,
            'canSubmit' => $canCreate
                && $periodeCutis->isNotEmpty()
                && $jenisCutis->isNotEmpty()
                && ($canReview ? $pegawaiOptions->isNotEmpty() : $pegawai !== null),
            'pegawai' => $pegawai,
            'pegawaiOptions' => $pegawaiOptions,
        ]);
    }

    public function store(
        StorePengajuanCutiRequest $request,
        PengajuanCutiService $pengajuanCutiService,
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
        $pengajuan = $pengajuanCutiService->submit($pegawai, $validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Mengajukan Cuti',
            "Pengajuan {$pengajuan->jenisCuti->nama} untuk {$pegawai->nama} ({$pegawai->nip}) selama {$pengajuan->lama_cuti} hari kerja.",
            'info',
        );

        return redirect()
            ->route('pengajuan-cuti.index', [
                'periode_cuti_id' => $pengajuan->periode_cuti_id,
                'status' => PengajuanCuti::STATUS_DIAJUKAN,
            ])
            ->with('success', 'Pengajuan cuti berhasil dikirim.');
    }

    public function review(
        ReviewPengajuanCutiRequest $request,
        PengajuanCutiService $pengajuanCutiService,
    ): RedirectResponse {
        $validated = $request->validated();
        $selectedIds = array_map('intval', $validated['selected_ids']);
        $note = isset($validated['catatan_validasi']) ? trim($validated['catatan_validasi']) : null;
        $count = $pengajuanCutiService->review(
            $selectedIds,
            $validated['action'],
            $note ?: null,
            $request->user(),
            $validated['signature_data'] ?? null,
            (bool) ($validated['save_signature'] ?? false),
        );
        $statusLabel = PengajuanCuti::STATUSES[$validated['action']];
        $actionLabel = match ($validated['action']) {
            PengajuanCuti::STATUS_DISETUJUI => 'Menyetujui',
            PengajuanCuti::STATUS_DITOLAK => 'Menolak',
            PengajuanCuti::STATUS_DIBATALKAN => 'Membatalkan',
        };

        ActivityLog::record(
            Auth::user(),
            'system',
            "{$actionLabel} Pengajuan Cuti",
            "Memproses {$count} pengajuan cuti menjadi status {$statusLabel}.",
            $validated['action'] === PengajuanCuti::STATUS_DISETUJUI ? 'success' : 'warning',
        );

        $filters = array_filter([
            'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
            'periode_cuti_id' => $validated['periode_cuti_id'] ?? null,
            'status' => $validated['status_filter'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return redirect()
            ->route('pengajuan-cuti.index', $filters)
            ->with('success', "{$count} pengajuan cuti berhasil diproses menjadi {$statusLabel}.");
    }

    public function destroy(\Illuminate\Http\Request $request, PengajuanCuti $pengajuanCuti): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menghapus data pengajuan cuti.');

        $pengajuanCuti->load(['pegawai', 'jenisCuti']);
        $nama = $pengajuanCuti->pegawai?->nama ?: 'Pegawai';
        $jenis = $pengajuanCuti->jenisCuti?->nama ?: 'Cuti';

        $pengajuanCuti->approvalLogs()->delete();
        $pengajuanCuti->delete();

        \App\Services\HeaderNotificationService::invalidateCache();

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus Pengajuan Cuti (Super Admin)',
            "Menghapus permanen pengajuan {$jenis} milik {$nama} ({$pengajuanCuti->lama_cuti} hari).",
            'warning',
        );

        return redirect()
            ->back()
            ->with('success', "Pengajuan cuti ({$jenis} — {$nama}) berhasil dihapus permanen.");
    }
}
