<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\KeluargaPegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PinjamanPegawai;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatHomebase;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPegawai;
use App\Models\RiwayatPekerjaan;
use App\Models\RiwayatPendidikanFormal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class HeaderNotificationService
{
    public function __construct(
        private readonly ?ApprovalWorkflowService $workflow = null,
    ) {}

    /**
     * @return array{items: Collection<int, array<string, mixed>>, unread_count: int}
     */
    public function forUser(?User $user, int $limit = 10): array
    {
        if (! $user) {
            return [
                'items' => collect(),
                'unread_count' => 0,
            ];
        }

        $workflow = $this->workflow ?? app(ApprovalWorkflowService::class);
        $scopedUnitIds = $user->scopedUnitKerjaIds();

        $readAtRaw = session('notifications_read_at');
        $readAt = $readAtRaw ? Carbon::parse($readAtRaw) : null;

        $items = collect();

        $canReviewCutiIzin = $user->isSuperAdmin()
            || $user->hasPermission('cuti.view')
            || $user->hasPermission('cuti.approve')
            || $user->hasPermission('validasi.view');

        $canReviewPinjaman = $user->isSuperAdmin()
            || $user->hasPermission('validasi.view')
            || $user->hasPermission('payroll.view')
            || $user->hasPermission('payroll.approve');

        // 1. Pengajuan Pinjaman menunggu persetujuan pada tahap user ini
        if ($canReviewPinjaman && Schema::hasTable('pinjaman_pegawais') && Route::has('pengajuan-pinjaman.index')) {
            $pendingPinjaman = PinjamanPegawai::query()
                ->with(['pegawai:id,user_id,nama,unit_kerja_id', 'jenisPinjaman:id,nama'])
                ->where('status', PinjamanPegawai::STATUS_DIAJUKAN)
                ->when(is_array($scopedUnitIds), fn (Builder $q) => $this->applyUnitScope($q, $scopedUnitIds))
                ->latest('updated_at')
                ->limit(15)
                ->get()
                ->filter(fn (PinjamanPegawai $p) => $workflow->canApprove($user, $p, ApprovalWorkflowService::KODE_PINJAMAN))
                ->take(5);

            foreach ($pendingPinjaman as $pinjaman) {
                $timestamp = $pinjaman->updated_at ?? $pinjaman->created_at ?? now();
                $step = max(1, (int) ($pinjaman->current_step ?: 1));
                $total = max(1, (int) ($pinjaman->total_steps ?: 3));
                $nominal = number_format((int) $pinjaman->pokok_pinjaman, 0, ',', '.');
                $jenis = $pinjaman->jenisPinjaman?->nama ?: 'pinjaman';

                $items->push([
                    'type' => 'warning',
                    'icon' => 'bi-cash-coin',
                    'title' => "Pengajuan Pinjaman (Tahap {$step}/{$total})",
                    'text' => ($pinjaman->pegawai?->nama ?: 'Pegawai')." mengajukan {$jenis} Rp {$nominal}.",
                    'url' => route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => $step]),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        // 2. Pengajuan Cuti menunggu persetujuan pada tahap user ini
        if ($canReviewCutiIzin && Schema::hasTable('pengajuan_cutis') && Route::has('pengajuan-cuti.index')) {
            $pendingCuti = PengajuanCuti::query()
                ->with('pegawai:id,user_id,nama,unit_kerja_id')
                ->where('status', PengajuanCuti::STATUS_DIAJUKAN)
                ->when(is_array($scopedUnitIds), fn (Builder $q) => $this->applyUnitScope($q, $scopedUnitIds))
                ->latest('updated_at')
                ->limit(15)
                ->get()
                ->filter(fn (PengajuanCuti $c) => $workflow->canApprove($user, $c, ApprovalWorkflowService::KODE_CUTI))
                ->take(5);

            foreach ($pendingCuti as $cuti) {
                $timestamp = $cuti->updated_at ?? $cuti->created_at ?? now();
                $step = max(1, (int) ($cuti->current_step ?: 1));
                $total = max(1, (int) ($cuti->total_steps ?: 1));
                $title = $total > 1 ? "Pengajuan Cuti (Tahap {$step}/{$total})" : 'Pengajuan Cuti Menunggu';

                $items->push([
                    'type' => 'warning',
                    'icon' => 'bi-calendar-check',
                    'title' => $title,
                    'text' => ($cuti->pegawai?->nama ?: 'Pegawai').' mengajukan cuti.',
                    'url' => route('pengajuan-cuti.index'),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        // 3. Pengajuan Izin menunggu persetujuan pada tahap user ini
        if ($canReviewCutiIzin && Schema::hasTable('pengajuan_izins') && Route::has('pengajuan-izin.index')) {
            $pendingIzin = PengajuanIzin::query()
                ->with('pegawai:id,user_id,nama,unit_kerja_id')
                ->where('status', PengajuanIzin::STATUS_DIAJUKAN)
                ->when(is_array($scopedUnitIds), fn (Builder $q) => $this->applyUnitScope($q, $scopedUnitIds))
                ->latest('updated_at')
                ->limit(15)
                ->get()
                ->filter(fn (PengajuanIzin $i) => $workflow->canApprove($user, $i, ApprovalWorkflowService::KODE_IZIN))
                ->take(5);

            foreach ($pendingIzin as $izin) {
                $timestamp = $izin->updated_at ?? $izin->created_at ?? now();
                $step = max(1, (int) ($izin->current_step ?: 1));
                $total = max(1, (int) ($izin->total_steps ?: 1));
                $title = $total > 1 ? "Pengajuan Izin (Tahap {$step}/{$total})" : 'Pengajuan Izin Menunggu';

                $items->push([
                    'type' => 'info',
                    'icon' => 'bi-clipboard-check',
                    'title' => $title,
                    'text' => ($izin->pegawai?->nama ?: 'Pegawai').' mengajukan izin.',
                    'url' => route('pengajuan-izin.index'),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        // 4. Update status pengajuan milik pegawai sendiri (14 hari terakhir)
        $ownPegawaiId = $user->pegawai?->id;
        if ($ownPegawaiId) {
            $since = now()->subDays(14);

            if (Schema::hasTable('pinjaman_pegawais') && Route::has('portal.pinjaman')) {
                $myPinjaman = PinjamanPegawai::query()
                    ->with('jenisPinjaman:id,nama')
                    ->where('pegawai_id', $ownPegawaiId)
                    ->whereIn('status', [PinjamanPegawai::STATUS_AKTIF, PinjamanPegawai::STATUS_DITOLAK])
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(3)
                    ->get();

                foreach ($myPinjaman as $p) {
                    $timestamp = $p->validated_at ?? $p->updated_at ?? now();
                    $approved = $p->status === PinjamanPegawai::STATUS_AKTIF;
                    $nominal = number_format((int) $p->pokok_pinjaman, 0, ',', '.');

                    $items->push([
                        'type' => $approved ? 'success' : 'danger',
                        'icon' => $approved ? 'bi-check2-circle' : 'bi-x-circle',
                        'title' => $approved ? 'Pengajuan Pinjaman Disetujui' : 'Pengajuan Pinjaman Ditolak',
                        'text' => ($p->jenisPinjaman?->nama ?: 'Pinjaman')." Rp {$nominal} ".($approved ? 'telah disetujui & aktif.' : 'ditolak.'),
                        'url' => route('portal.pinjaman'),
                        'time' => $timestamp->diffForHumans(),
                        'timestamp' => $timestamp,
                        'unread' => $readAt === null || $timestamp->gt($readAt),
                    ]);
                }
            }

            if (Schema::hasTable('pengajuan_cutis') && Route::has('portal.cuti')) {
                $myCuti = PengajuanCuti::query()
                    ->where('pegawai_id', $ownPegawaiId)
                    ->whereIn('status', [PengajuanCuti::STATUS_DISETUJUI, PengajuanCuti::STATUS_DITOLAK])
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(3)
                    ->get();

                foreach ($myCuti as $c) {
                    $timestamp = $c->updated_at ?? now();
                    $approved = $c->status === PengajuanCuti::STATUS_DISETUJUI;

                    $items->push([
                        'type' => $approved ? 'success' : 'danger',
                        'icon' => $approved ? 'bi-check2-circle' : 'bi-x-circle',
                        'title' => $approved ? 'Pengajuan Cuti Disetujui' : 'Pengajuan Cuti Ditolak',
                        'text' => 'Pengajuan cuti Anda telah '.($approved ? 'disetujui.' : 'ditolak.'),
                        'url' => route('portal.cuti'),
                        'time' => $timestamp->diffForHumans(),
                        'timestamp' => $timestamp,
                        'unread' => $readAt === null || $timestamp->gt($readAt),
                    ]);
                }
            }

            if (Schema::hasTable('pengajuan_izins') && Route::has('portal.izin')) {
                $myIzin = PengajuanIzin::query()
                    ->where('pegawai_id', $ownPegawaiId)
                    ->whereIn('status', [PengajuanIzin::STATUS_DISETUJUI, PengajuanIzin::STATUS_DITOLAK])
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(3)
                    ->get();

                foreach ($myIzin as $i) {
                    $timestamp = $i->updated_at ?? now();
                    $approved = $i->status === PengajuanIzin::STATUS_DISETUJUI;

                    $items->push([
                        'type' => $approved ? 'success' : 'danger',
                        'icon' => $approved ? 'bi-check2-circle' : 'bi-x-circle',
                        'title' => $approved ? 'Pengajuan Izin Disetujui' : 'Pengajuan Izin Ditolak',
                        'text' => 'Pengajuan izin Anda telah '.($approved ? 'disetujui.' : 'ditolak.'),
                        'url' => route('portal.izin'),
                        'time' => $timestamp->diffForHumans(),
                        'timestamp' => $timestamp,
                        'unread' => $readAt === null || $timestamp->gt($readAt),
                    ]);
                }
            }
        }

        // 5. Ringkasan Validasi Data menunggu persetujuan (ter-scope per unit jika bukan akses universitas)
        if ($user->hasPermission('validasi.view') && Route::has('monitoring-validasi.index')) {
            $validationSources = [
                ['table' => 'keluarga_pegawais', 'model' => KeluargaPegawai::class, 'label' => 'Data Keluarga', 'route' => 'validasi-keluarga.index'],
                ['table' => 'riwayat_homebases', 'model' => RiwayatHomebase::class, 'label' => 'Riwayat Homebase', 'route' => 'validasi-homebase.index'],
                ['table' => 'riwayat_pangkats', 'model' => RiwayatPangkat::class, 'label' => 'Riwayat Pangkat', 'route' => 'validasi-pangkat.index'],
                ['table' => 'riwayat_pendidikan_formals', 'model' => RiwayatPendidikanFormal::class, 'label' => 'Pendidikan Formal', 'route' => 'validasi-pendidikan-formal.index'],
                ['table' => 'riwayat_diklats', 'model' => RiwayatDiklat::class, 'label' => 'Riwayat Diklat', 'route' => 'validasi-diklat.index'],
                ['table' => 'riwayat_pekerjaans', 'model' => RiwayatPekerjaan::class, 'label' => 'Riwayat Pekerjaan', 'route' => 'validasi-riwayat-pekerjaan.index'],
                ['table' => 'riwayat_pegawais', 'model' => RiwayatPegawai::class, 'label' => 'Riwayat Pegawai', 'route' => 'monitoring-validasi.index'],
            ];

            foreach ($validationSources as $source) {
                if (! Schema::hasTable($source['table'])) {
                    continue;
                }

                $query = $source['model']::query()
                    ->where('status', 'diajukan')
                    ->when(is_array($scopedUnitIds), fn (Builder $q) => $this->applyUnitScope($q, $scopedUnitIds));

                $count = (clone $query)->count();
                if ($count > 0) {
                    $latest = (clone $query)->latest('updated_at')->value('updated_at');
                    $timestamp = $latest ? Carbon::parse($latest) : now();
                    $targetUrl = Route::has($source['route'])
                        ? route($source['route'])
                        : route('monitoring-validasi.index');

                    $items->push([
                        'type' => 'primary',
                        'icon' => 'bi-patch-check',
                        'title' => "Validasi {$source['label']}",
                        'text' => "{$count} pengajuan menunggu persetujuan.",
                        'url' => $targetUrl,
                        'time' => $timestamp->diffForHumans(),
                        'timestamp' => $timestamp,
                        'unread' => $readAt === null || $timestamp->gt($readAt),
                    ]);
                }
            }
        }

        // 6. Aktivitas terbaru pengguna / sistem
        if (Schema::hasTable('activity_logs') && Route::has('activity.index')) {
            $logs = ActivityLog::query()
                ->where('user_id', $user->id)
                ->latest('created_at')
                ->limit(5)
                ->get();

            foreach ($logs as $log) {
                $timestamp = $log->created_at ?? now();
                $items->push([
                    'type' => in_array($log->type, ['success', 'warning', 'danger', 'info'], true) ? $log->type : 'info',
                    'icon' => match ($log->type) {
                        'success' => 'bi-check2-circle',
                        'warning' => 'bi-exclamation-triangle',
                        'danger' => 'bi-shield-exclamation',
                        default => 'bi-activity',
                    },
                    'title' => $log->title,
                    'text' => $log->description ?: 'Aktivitas tercatat di sistem.',
                    'url' => route('activity.index'),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        $sorted = $items
            ->sortByDesc(fn (array $item) => $item['timestamp']->getTimestamp())
            ->values();

        $unreadCount = $sorted->where('unread', true)->count();

        return [
            'items' => $sorted->take($limit)->values(),
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * @param  array<int, int>  $scopedUnitIds
     */
    private function applyUnitScope(Builder $query, array $scopedUnitIds): void
    {
        if ($scopedUnitIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('pegawai', fn (Builder $pq) => $pq->inUnitKerjaIds($scopedUnitIds));
    }
}
