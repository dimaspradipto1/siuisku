<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PinjamanPegawai;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanPinjamanController extends Controller
{
    public static function canAccessAllPinjaman(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }

        $activeKode = $user->activeRole()?->kode;
        if ($activeKode !== null) {
            return in_array($activeKode, ['keuangan_bauk', 'pimpinan_universitas'], true);
        }

        return in_array($user->roles, ['keuangan_bauk', 'pimpinan_universitas'], true);
    }

    public function index(Request $request, ApprovalWorkflowService $workflow): View|RedirectResponse
    {
        $user = $request->user();
        if (! self::canAccessAllPinjaman($user)) {
            return redirect()->route('portal.pinjaman');
        }

        $scopedUnitIds = $user->scopedUnitKerjaIds();
        $isUnitScoped = is_array($scopedUnitIds);

        $status = (string) $request->query('status', '');
        $sumber = (string) $request->query('sumber', '');
        $tahap = $request->integer('tahap');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = PinjamanPegawai::query()
            ->with(['pegawai.unitKerja:id,nama', 'pegawai.user.userRoles.unitKerja:id,nama', 'jenisPinjaman:id,kode,nama', 'approvalLogs.approver:id,name', 'pembayarans.recorder:id,name'])
            ->when($isUnitScoped, function ($q) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->whereHas('pegawai', fn ($pq) => $pq->inUnitKerjaIds($scopedUnitIds));
            });

        $summary = [
            'tahap_1' => (clone $baseQuery)->where('status', PinjamanPegawai::STATUS_DIAJUKAN)->where('current_step', 1)->count(),
            'tahap_2' => (clone $baseQuery)->where('status', PinjamanPegawai::STATUS_DIAJUKAN)->where('current_step', 2)->count(),
            'aktif_count' => (clone $baseQuery)->where('status', PinjamanPegawai::STATUS_AKTIF)->count(),
            'aktif_sisa' => (int) (clone $baseQuery)->where('status', PinjamanPegawai::STATUS_AKTIF)->sum('sisa_pinjaman'),
            'lunas_count' => (clone $baseQuery)->where('status', PinjamanPegawai::STATUS_LUNAS)->count(),
        ];

        $items = (clone $baseQuery)
            ->when($status !== '' && array_key_exists($status, PinjamanPegawai::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($sumber === 'gaji', fn ($q) => $q->where('potong_gaji', true)->where('potong_insentif', false))
            ->when($sumber === 'insentif', fn ($q) => $q->where('potong_gaji', false)->where('potong_insentif', true))
            ->when($sumber === 'keduanya', fn ($q) => $q->where('potong_gaji', true)->where('potong_insentif', true))
            ->when($tahap >= 1 && $tahap <= 2, fn ($q) => $q->where('status', PinjamanPegawai::STATUS_DIAJUKAN)->where('current_step', $tahap))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('pegawai', fn ($pq) => $pq
                    ->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%"));
            })
            ->orderByRaw("CASE WHEN status = 'diajukan' THEN 0 WHEN status = 'aktif' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get();

        $canApproveMap = [];
        $approvalMilestonesMap = [];
        $monthlyMilestonesMap = [];
        foreach ($items as $it) {
            $canApproveMap[$it->id] = $it->status === PinjamanPegawai::STATUS_DIAJUKAN
                && $workflow->canApprove($user, $it, ApprovalWorkflowService::KODE_PINJAMAN);
            $approvalMilestonesMap[$it->id] = $workflow->buildMilestoneTimeline(
                $it,
                ApprovalWorkflowService::KODE_PINJAMAN,
                $it->pegawai?->nama,
            );
            $monthlyMilestonesMap[$it->id] = $it->monthlyDeductionMilestones();
        }

        return view('layouts.pages.pengajuan-pinjaman.index', [
            'items' => $items,
            'summary' => $summary,
            'canApproveMap' => $canApproveMap,
            'approvalMilestonesMap' => $approvalMilestonesMap,
            'monthlyMilestonesMap' => $monthlyMilestonesMap,
            'status' => $status,
            'sumber' => $sumber,
            'tahap' => $tahap,
            'search' => $search,
            'steps' => $workflow->stepsFor(ApprovalWorkflowService::KODE_PINJAMAN),
            'canManagePayment' => $user->isSuperAdmin() || $user->hasPermission('payroll.process'),
        ]);
    }

    public function review(Request $request, PinjamanPegawai $pinjamanPegawai, ApprovalWorkflowService $workflow): RedirectResponse
    {
        abort_unless(self::canAccessAllPinjaman($request->user()), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:disetujui,ditolak'],
            'catatan_validasi' => ['nullable', 'string', 'max:500'],
        ]);

        if ($pinjamanPegawai->status !== PinjamanPegawai::STATUS_DIAJUKAN) {
            return redirect()->back()->with('error', 'Pengajuan pinjaman ini sudah diproses.');
        }

        $cleanNote = isset($validated['catatan_validasi'])
            ? trim(html_entity_decode(strip_tags((string) $validated['catatan_validasi']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            : '';

        $pinjamanPegawai->load('pegawai');
        $result = $workflow->processDecision(
            $pinjamanPegawai,
            ApprovalWorkflowService::KODE_PINJAMAN,
            $validated['action'],
            $cleanNote !== '' ? $cleanNote : null,
            $request->user(),
        );

        \App\Services\HeaderNotificationService::invalidateCache();

        $pemohonUser = $pinjamanPegawai->pegawai?->user_id
            ? \App\Models\User::with('pegawai')->find($pinjamanPegawai->pegawai->user_id)
            : null;
        $pinjamanPegawai->refresh();
        app(\App\Services\ExternalNotificationService::class)->notifyDecision(
            'Pinjaman',
            $pinjamanPegawai->statusLabel(),
            $request->user()->name,
            $cleanNote !== '' ? $cleanNote : null,
            $pemohonUser,
        );

        $msg = match (true) {
            $validated['action'] === 'ditolak' => "Pengajuan pinjaman {$pinjamanPegawai->pegawai?->nama} ditolak pada {$result['step_name']}.",
            $result['is_final'] => "Pengajuan pinjaman {$pinjamanPegawai->pegawai?->nama} disetujui final dan kini AKTIF (otomatis dipotong pada Slip Gaji).",
            default => "Pengajuan pinjaman {$pinjamanPegawai->pegawai?->nama} lolos {$result['step_name']} dan diteruskan ke Tahap {$result['current_step']}/{$result['total_steps']}.",
        };

        ActivityLog::record(
            Auth::user(),
            'system',
            'Verifikasi Pengajuan Pinjaman',
            $msg,
            $validated['action'] === 'ditolak' ? 'warning' : 'success',
        );

        return redirect()->route('pengajuan-pinjaman.index', $request->only(['status', 'tahap', 'q']))
            ->with('success', $msg);
    }

    public function destroy(Request $request, PinjamanPegawai $pinjamanPegawai): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->hasPermission('payroll.process')), 403);

        $pinjamanPegawai->load(['pegawai', 'jenisPinjaman']);
        $nama = $pinjamanPegawai->pegawai?->nama ?: 'Pegawai';
        $jenis = $pinjamanPegawai->jenisPinjaman?->nama ?: 'Pinjaman';
        $pokok = number_format($pinjamanPegawai->pokok_pinjaman, 0, ',', '.');

        $pinjamanPegawai->pembayarans()->delete();
        $pinjamanPegawai->approvalLogs()->delete();
        $pinjamanPegawai->delete();

        \App\Services\HeaderNotificationService::invalidateCache();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Data Pinjaman Pegawai',
            "Menghapus {$jenis} milik {$nama} sebesar Rp {$pokok}.",
            'warning',
        );

        return redirect()->route('pengajuan-pinjaman.index', $request->only(['status', 'sumber', 'tahap', 'q']))
            ->with('success', "Data pinjaman ({$jenis} — {$nama}) berhasil dihapus.");
    }

    public function exportReport(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless(self::canAccessAllPinjaman($user), 403);

        $scopedUnitIds = $user->scopedUnitKerjaIds();
        $rows = PinjamanPegawai::query()
            ->with(['pegawai.unitKerja:id,nama', 'pegawai.user.userRoles.unitKerja:id,nama', 'jenisPinjaman:id,nama', 'approvalLogs.approver:id,name'])
            ->when(is_array($scopedUnitIds), function ($q) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $q->whereHas('pegawai', fn ($pq) => $pq->inUnitKerjaIds($scopedUnitIds));
            })
            ->orderByDesc('created_at')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report Pinjaman Pegawai');
        $sheet->fromArray([[
            'No', 'NUP', 'Nama Pegawai', 'Unit Kerja', 'Jenis Pinjaman', 'Sumber Pemotongan',
            'Tgl Ajukan', 'Komitmen Mulai Potong', 'Pokok (Rp)', 'Tenor (Bln)',
            'Cicilan/Bln (Rp)', 'Sisa Pokok (Rp)', 'Denda Berjalan (Rp)', 'Status', 'Riwayat Verifikasi',
        ]], null, 'A1');
        $sheet->getStyle('A1:O1')->getFont()->setBold(true);

        $line = 2;
        foreach ($rows as $idx => $item) {
            $history = $item->approvalLogs->map(fn ($l) => "T{$l->step_order}: ".ucfirst($l->action).' ('.$l->approver?->name.')')->implode(' | ');
            $sheet->fromArray([[
                $idx + 1,
                $item->pegawai?->nip ?: '-',
                $item->pegawai?->nama ?: '-',
                $item->pegawai?->displayUnitName() ?: '-',
                $item->jenisPinjaman?->nama ?: '-',
                $item->sumberPotongLabel(),
                $item->tanggal_pinjam?->format('d/m/Y') ?: '-',
                $item->mulaiPotongPeriodeLabel(),
                $item->pokok_pinjaman,
                $item->tenor_bulan,
                $item->cicilan_per_bulan,
                $item->sisa_pinjaman,
                $item->runningLateFee(),
                $item->statusLabel(),
                $history ?: '-',
            ]], null, 'A'.$line++);
        }

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'report-pinjaman-pegawai-'.now('Asia/Jakarta')->format('Ymd-His').'.xlsx';

        return response()->streamDownload(static function () use ($writer, $spreadsheet): void {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
