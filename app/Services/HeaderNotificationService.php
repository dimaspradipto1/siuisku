<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\KeluargaPegawai;
use App\Models\PengajuanApprovalLog;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class HeaderNotificationService
{
    public function __construct(
        private readonly ?ApprovalWorkflowService $workflow = null,
    ) {}

    private const CACHE_TTL_SECONDS = 30;

    public static function cacheVersion(): int
    {
        return (int) Cache::get('notif_cache_ver', 1);
    }

    public static function invalidateCache(): void
    {
        Cache::forever('notif_cache_ver', self::cacheVersion() + 1);
    }

    /**
     * Hitung badge notifikasi sidebar untuk menu Cuti & Izin pada setiap pengguna terkait
     * (Atasan Tahap 1, SDM Tahap 2, WR II Tahap 3, Super Admin, dan Staff pemohon).
     *
     * @return array{approver_cuti: int, approver_izin: int, approver_total: int, portal_cuti: int, portal_izin: int, portal_total: int}
     */
    public function sidebarCutiIzinCounts(?User $user): array
    {
        $counts = [
            'approver_cuti' => 0,
            'approver_izin' => 0,
            'approver_total' => 0,
            'portal_cuti' => 0,
            'portal_izin' => 0,
            'portal_total' => 0,
        ];

        if (! $user) {
            return $counts;
        }

        $ver = self::cacheVersion();
        $roleKey = (string) (session('active_role_id') ?? 'default');
        $seenHash = md5((string) (session('portal_cuti_seen_at') ?? '').'|'.(string) (session('portal_izin_seen_at') ?? ''));
        $cacheKey = "notif:sidebar:v{$ver}:u{$user->id}:r{$roleKey}:s{$seenHash}";

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, fn (): array => $this->computeSidebarCutiIzinCounts($user, $counts));
    }

    /**
     * @param  array{approver_cuti: int, approver_izin: int, approver_total: int, portal_cuti: int, portal_izin: int, portal_total: int}  $counts
     * @return array{approver_cuti: int, approver_izin: int, approver_total: int, portal_cuti: int, portal_izin: int, portal_total: int}
     */
    private function computeSidebarCutiIzinCounts(User $user, array $counts): array
    {

        $workflow = $this->workflow ?? app(ApprovalWorkflowService::class);
        $scopedUnitIds = $user->scopedUnitKerjaIds();
        $canReviewCutiIzin = $user->isSuperAdmin()
            || $user->hasPermission('cuti.view')
            || $user->hasPermission('cuti.approve');

        if ($canReviewCutiIzin && Schema::hasTable('pengajuan_cutis')) {
            $pendingCutis = PengajuanCuti::query()
                ->with('pegawai:id,user_id,unit_kerja_id')
                ->where('status', PengajuanCuti::STATUS_DIAJUKAN)
                ->when(is_array($scopedUnitIds), function (Builder $q) use ($scopedUnitIds, $user): void {
                    $q->where(function (Builder $sub) use ($scopedUnitIds, $user): void {
                        $this->applyUnitScope($sub, $scopedUnitIds);
                        if (Schema::hasColumn('pengajuan_cutis', 'atasan_user_id')) {
                            $sub->orWhere('atasan_user_id', $user->id);
                        }
                    });
                })
                ->get(['id', 'pegawai_id', 'status', 'current_step', 'total_steps']);

            $counts['approver_cuti'] = $pendingCutis
                ->filter(fn (PengajuanCuti $c): bool => $workflow->canApprove($user, $c, ApprovalWorkflowService::KODE_CUTI))
                ->count();
        }

        if ($canReviewCutiIzin && Schema::hasTable('pengajuan_izins')) {
            $pendingIzins = PengajuanIzin::query()
                ->with('pegawai:id,user_id,unit_kerja_id')
                ->where('status', PengajuanIzin::STATUS_DIAJUKAN)
                ->when(is_array($scopedUnitIds), function (Builder $q) use ($scopedUnitIds, $user): void {
                    $q->where(function (Builder $sub) use ($scopedUnitIds, $user): void {
                        $this->applyUnitScope($sub, $scopedUnitIds);
                        if (Schema::hasColumn('pengajuan_izins', 'atasan_user_id')) {
                            $sub->orWhere('atasan_user_id', $user->id);
                        }
                    });
                })
                ->get(['id', 'pegawai_id', 'status', 'current_step', 'total_steps']);

            $counts['approver_izin'] = $pendingIzins
                ->filter(fn (PengajuanIzin $i): bool => $workflow->canApprove($user, $i, ApprovalWorkflowService::KODE_IZIN))
                ->count();
        }

        $ownPegawaiId = $user->pegawai?->id;
        if ($ownPegawaiId) {
            $cutiSeenRaw = session('portal_cuti_seen_at') ?? \Illuminate\Support\Facades\Cache::get("notif_seen:portal_cuti:{$user->id}");
            $cutiSeenAt = $cutiSeenRaw ? Carbon::parse($cutiSeenRaw) : null;
            if (Schema::hasTable('pengajuan_cutis')) {
                $q = PengajuanCuti::query()->where('pegawai_id', $ownPegawaiId);
                if ($cutiSeenAt !== null) {
                    $q->where('updated_at', '>', $cutiSeenAt);
                } else {
                    $q->where(function (Builder $sub): void {
                        $sub->where('status', PengajuanCuti::STATUS_DIAJUKAN)
                            ->orWhere('updated_at', '>=', now()->subDays(7));
                    });
                }
                $counts['portal_cuti'] = $q->count();
            }

            $izinSeenRaw = session('portal_izin_seen_at') ?? \Illuminate\Support\Facades\Cache::get("notif_seen:portal_izin:{$user->id}");
            $izinSeenAt = $izinSeenRaw ? Carbon::parse($izinSeenRaw) : null;
            if (Schema::hasTable('pengajuan_izins')) {
                $q = PengajuanIzin::query()->where('pegawai_id', $ownPegawaiId);
                if ($izinSeenAt !== null) {
                    $q->where('updated_at', '>', $izinSeenAt);
                } else {
                    $q->where(function (Builder $sub): void {
                        $sub->where('status', PengajuanIzin::STATUS_DIAJUKAN)
                            ->orWhere('updated_at', '>=', now()->subDays(7));
                    });
                }
                $counts['portal_izin'] = $q->count();
            }
        }

        $counts['approver_total'] = $counts['approver_cuti'] + $counts['approver_izin'];
        $counts['portal_total'] = $counts['portal_cuti'] + $counts['portal_izin'];

        return $counts;
    }

    public static function markPortalSeen(?User $user, string $tipe): void
    {
        if (! $user || ! in_array($tipe, ['cuti', 'izin'], true)) {
            return;
        }
        $now = now()->addSecond()->toIso8601String();
        session()->put("portal_{$tipe}_seen_at", $now);
        Cache::forever("notif_seen:portal_{$tipe}:{$user->id}", $now);
        self::invalidateCache();
    }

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

        $ver = self::cacheVersion();
        $roleKey = (string) (session('active_role_id') ?? 'default');
        $readHash = md5((string) (session('notifications_read_at') ?? ''));
        $cacheKey = "notif:header_arr:v{$ver}:u{$user->id}:r{$roleKey}:l{$limit}:rd{$readHash}";

        $cached = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, fn (): array => $this->computeForUser($user, $limit));

        if (! is_array($cached) || ! is_array($cached['items'] ?? null)) {
            $cached = $this->computeForUser($user, $limit);
            Cache::put($cacheKey, $cached, self::CACHE_TTL_SECONDS);
        }

        return [
            'items' => collect($cached['items']),
            'unread_count' => (int) ($cached['unread_count'] ?? 0),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, unread_count: int}
     */
    private function computeForUser(User $user, int $limit): array
    {

        $workflow = $this->workflow ?? app(ApprovalWorkflowService::class);
        $scopedUnitIds = $user->scopedUnitKerjaIds();

        $readAtRaw = session('notifications_read_at');
        $readAt = $readAtRaw ? Carbon::parse($readAtRaw) : null;

        $items = collect();

        $canReviewCutiIzin = $user->isSuperAdmin()
            || $user->hasPermission('cuti.view')
            || $user->hasPermission('cuti.approve')
            || $user->hasPermission('validasi.view');

        $canReviewPinjaman = \App\Http\Controllers\PengajuanPinjamanController::canAccessAllPinjaman($user);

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
                $total = max(1, (int) ($pinjaman->total_steps ?: 2));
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
                ->when(is_array($scopedUnitIds), function (Builder $q) use ($scopedUnitIds, $user): void {
                    $q->where(function (Builder $sub) use ($scopedUnitIds, $user): void {
                        $this->applyUnitScope($sub, $scopedUnitIds);
                        if (Schema::hasColumn('pengajuan_cutis', 'atasan_user_id')) {
                            $sub->orWhere('atasan_user_id', $user->id);
                        }
                    });
                })
                ->latest('updated_at')
                ->limit(15)
                ->get()
                ->filter(fn (PengajuanCuti $c) => $workflow->canApprove($user, $c, ApprovalWorkflowService::KODE_CUTI))
                ->take(5);

            foreach ($pendingCuti as $cuti) {
                $timestamp = $cuti->updated_at ?? $cuti->created_at ?? now();
                $step = max(1, (int) ($cuti->current_step ?: 1));
                $total = max(1, (int) ($cuti->total_steps ?: 1));
                $stageLabel = $total === 3 ? match ($step) {
                    1 => 'Atasan',
                    2 => 'SDM',
                    3 => 'WR II',
                    default => "Tahap {$step}",
                } : null;
                $title = $total > 1
                    ? ($stageLabel ? "Pengajuan Cuti (Tahap {$step}/{$total} - {$stageLabel})" : "Pengajuan Cuti (Tahap {$step}/{$total})")
                    : 'Pengajuan Cuti Menunggu';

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
                ->when(is_array($scopedUnitIds), function (Builder $q) use ($scopedUnitIds, $user): void {
                    $q->where(function (Builder $sub) use ($scopedUnitIds, $user): void {
                        $this->applyUnitScope($sub, $scopedUnitIds);
                        if (Schema::hasColumn('pengajuan_izins', 'atasan_user_id')) {
                            $sub->orWhere('atasan_user_id', $user->id);
                        }
                    });
                })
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

        // 4. Update hasil validasi pengajuan & riwayat milik pegawai sendiri (14 hari terakhir)
        $ownPegawaiId = $user->pegawai?->id;
        if ($ownPegawaiId) {
            $since = now()->subDays(14);
            $hasApprovalLogsTable = Schema::hasTable('pengajuan_approval_logs');

            // 4a. Pinjaman milik sendiri (per tahap validasi + status akhir)
            if (Schema::hasTable('pinjaman_pegawais') && Route::has('portal.pinjaman')) {
                $myPinjamans = PinjamanPegawai::query()
                    ->with(['jenisPinjaman:id,nama', 'approvalLogs.approver:id,name'])
                    ->where('pegawai_id', $ownPegawaiId)
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(5)
                    ->get();

                foreach ($myPinjamans as $p) {
                    $total = max(1, (int) ($p->total_steps ?: 3));
                    $nominal = number_format((int) $p->pokok_pinjaman, 0, ',', '.');
                    $jenis = $p->jenisPinjaman?->nama ?: 'Pinjaman';
                    $logs = $hasApprovalLogsTable
                        ? $p->approvalLogs->filter(fn (PengajuanApprovalLog $l) => ($l->acted_at ?? $l->created_at)?->gte($since))
                        : collect();

                    if ($logs->isNotEmpty()) {
                        foreach ($logs as $log) {
                            $timestamp = $log->acted_at ?? $log->created_at ?? $p->updated_at ?? now();
                            $step = max(1, (int) $log->step_order);
                            $approver = $log->approver?->name ?: 'Validator';
                            $rejected = $log->action === 'ditolak';
                            $isFinal = ! $rejected && ($step >= $total || $p->status === PinjamanPegawai::STATUS_AKTIF);

                            $title = match (true) {
                                $rejected => "Pengajuan Pinjaman Ditolak (Tahap {$step}/{$total})",
                                $isFinal => 'Pengajuan Pinjaman Disetujui',
                                default => "Pinjaman Lolos Tahap {$step}/{$total}",
                            };

                            $nextStep = min($total, $step + 1);
                            $text = match (true) {
                                $rejected => "{$jenis} Rp {$nominal} ditolak oleh {$approver}".($log->catatan ? ": {$log->catatan}" : '.'),
                                $isFinal => "{$jenis} Rp {$nominal} disetujui final oleh {$approver} & kini aktif.",
                                default => "{$jenis} Rp {$nominal} diverifikasi oleh {$approver}, diteruskan ke Tahap {$nextStep}/{$total}.",
                            };

                            $items->push([
                                'type' => $rejected ? 'danger' : ($isFinal ? 'success' : 'info'),
                                'icon' => $rejected ? 'bi-x-circle' : ($isFinal ? 'bi-check2-circle' : 'bi-arrow-right-circle'),
                                'title' => $title,
                                'text' => $text,
                                'url' => route('portal.pinjaman'),
                                'time' => $timestamp->diffForHumans(),
                                'timestamp' => $timestamp,
                                'unread' => $readAt === null || $timestamp->gt($readAt),
                            ]);
                        }
                    } elseif (in_array($p->status, [PinjamanPegawai::STATUS_AKTIF, PinjamanPegawai::STATUS_DITOLAK], true)) {
                        $timestamp = $p->validated_at ?? $p->updated_at ?? now();
                        $approved = $p->status === PinjamanPegawai::STATUS_AKTIF;

                        $items->push([
                            'type' => $approved ? 'success' : 'danger',
                            'icon' => $approved ? 'bi-check2-circle' : 'bi-x-circle',
                            'title' => $approved ? 'Pengajuan Pinjaman Disetujui' : 'Pengajuan Pinjaman Ditolak',
                            'text' => "{$jenis} Rp {$nominal} ".($approved ? 'telah disetujui & aktif.' : 'ditolak.'),
                            'url' => route('portal.pinjaman'),
                            'time' => $timestamp->diffForHumans(),
                            'timestamp' => $timestamp,
                            'unread' => $readAt === null || $timestamp->gt($readAt),
                        ]);
                    }
                }
            }

            // 4b. Cuti milik sendiri (per tahap validasi + status akhir)
            if (Schema::hasTable('pengajuan_cutis') && Route::has('portal.cuti')) {
                $myCutis = PengajuanCuti::query()
                    ->with('approvalLogs.approver:id,name')
                    ->where('pegawai_id', $ownPegawaiId)
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(5)
                    ->get();

                foreach ($myCutis as $c) {
                    $total = max(1, (int) ($c->total_steps ?: 1));
                    $logs = $hasApprovalLogsTable
                        ? $c->approvalLogs->filter(fn (PengajuanApprovalLog $l) => ($l->acted_at ?? $l->created_at)?->gte($since))
                        : collect();

                    if ($logs->isNotEmpty()) {
                        foreach ($logs as $log) {
                            $timestamp = $log->acted_at ?? $log->created_at ?? $c->updated_at ?? now();
                            $step = max(1, (int) $log->step_order);
                            $approver = $log->approver?->name ?: 'Validator';
                            $rejected = $log->action === 'ditolak';
                            $isFinal = ! $rejected && ($step >= $total || $c->status === PengajuanCuti::STATUS_DISETUJUI);

                            $title = match (true) {
                                $rejected => 'Pengajuan Cuti Ditolak',
                                $isFinal => 'Pengajuan Cuti Disetujui',
                                default => "Pengajuan Cuti Lolos Tahap {$step}/{$total}",
                            };

                            $nextStep = min($total, $step + 1);
                            $text = match (true) {
                                $rejected => "Pengajuan cuti Anda ditolak oleh {$approver}".($log->catatan ? ": {$log->catatan}" : '.'),
                                $isFinal => "Pengajuan cuti Anda telah disetujui oleh {$approver}.",
                                default => "Pengajuan cuti diverifikasi oleh {$approver}, diteruskan ke Tahap {$nextStep}/{$total}.",
                            };

                            $items->push([
                                'type' => $rejected ? 'danger' : ($isFinal ? 'success' : 'info'),
                                'icon' => $rejected ? 'bi-x-circle' : ($isFinal ? 'bi-check2-circle' : 'bi-arrow-right-circle'),
                                'title' => $title,
                                'text' => $text,
                                'url' => route('portal.cuti'),
                                'time' => $timestamp->diffForHumans(),
                                'timestamp' => $timestamp,
                                'unread' => $readAt === null || $timestamp->gt($readAt),
                            ]);
                        }
                    } elseif (in_array($c->status, [PengajuanCuti::STATUS_DISETUJUI, PengajuanCuti::STATUS_DITOLAK], true)) {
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
            }

            // 4c. Izin milik sendiri (per tahap validasi + status akhir)
            if (Schema::hasTable('pengajuan_izins') && Route::has('portal.izin')) {
                $myIzins = PengajuanIzin::query()
                    ->with('approvalLogs.approver:id,name')
                    ->where('pegawai_id', $ownPegawaiId)
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(5)
                    ->get();

                foreach ($myIzins as $i) {
                    $total = max(1, (int) ($i->total_steps ?: 1));
                    $logs = $hasApprovalLogsTable
                        ? $i->approvalLogs->filter(fn (PengajuanApprovalLog $l) => ($l->acted_at ?? $l->created_at)?->gte($since))
                        : collect();

                    if ($logs->isNotEmpty()) {
                        foreach ($logs as $log) {
                            $timestamp = $log->acted_at ?? $log->created_at ?? $i->updated_at ?? now();
                            $step = max(1, (int) $log->step_order);
                            $approver = $log->approver?->name ?: 'Validator';
                            $rejected = $log->action === 'ditolak';
                            $isFinal = ! $rejected && ($step >= $total || $i->status === PengajuanIzin::STATUS_DISETUJUI);

                            $title = match (true) {
                                $rejected => 'Pengajuan Izin Ditolak',
                                $isFinal => 'Pengajuan Izin Disetujui',
                                default => "Pengajuan Izin Lolos Tahap {$step}/{$total}",
                            };

                            $nextStep = min($total, $step + 1);
                            $text = match (true) {
                                $rejected => "Pengajuan izin Anda ditolak oleh {$approver}".($log->catatan ? ": {$log->catatan}" : '.'),
                                $isFinal => "Pengajuan izin Anda telah disetujui oleh {$approver}.",
                                default => "Pengajuan izin diverifikasi oleh {$approver}, diteruskan ke Tahap {$nextStep}/{$total}.",
                            };

                            $items->push([
                                'type' => $rejected ? 'danger' : ($isFinal ? 'success' : 'info'),
                                'icon' => $rejected ? 'bi-x-circle' : ($isFinal ? 'bi-check2-circle' : 'bi-arrow-right-circle'),
                                'title' => $title,
                                'text' => $text,
                                'url' => route('portal.izin'),
                                'time' => $timestamp->diffForHumans(),
                                'timestamp' => $timestamp,
                                'unread' => $readAt === null || $timestamp->gt($readAt),
                            ]);
                        }
                    } elseif (in_array($i->status, [PengajuanIzin::STATUS_DISETUJUI, PengajuanIzin::STATUS_DITOLAK], true)) {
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

            // 4d. Hasil validasi data keluarga & riwayat milik pegawai sendiri
            $ownValidationSources = [
                ['table' => 'keluarga_pegawais', 'model' => KeluargaPegawai::class, 'label' => 'Data Keluarga'],
                ['table' => 'riwayat_homebases', 'model' => RiwayatHomebase::class, 'label' => 'Riwayat Homebase'],
                ['table' => 'riwayat_pangkats', 'model' => RiwayatPangkat::class, 'label' => 'Riwayat Pangkat'],
                ['table' => 'riwayat_pendidikan_formals', 'model' => RiwayatPendidikanFormal::class, 'label' => 'Pendidikan Formal'],
                ['table' => 'riwayat_diklats', 'model' => RiwayatDiklat::class, 'label' => 'Riwayat Diklat'],
                ['table' => 'riwayat_pekerjaans', 'model' => RiwayatPekerjaan::class, 'label' => 'Riwayat Pekerjaan'],
                ['table' => 'riwayat_pegawais', 'model' => RiwayatPegawai::class, 'label' => 'Riwayat Pegawai'],
            ];

            $biodataUrl = Route::has('biodata.index') ? route('biodata.index') : route('notifications.index');
            foreach ($ownValidationSources as $src) {
                if (! Schema::hasTable($src['table'])) {
                    continue;
                }

                $rows = $src['model']::query()
                    ->where('pegawai_id', $ownPegawaiId)
                    ->whereIn('status', ['disetujui', 'ditolak'])
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(2)
                    ->get();

                foreach ($rows as $row) {
                    $timestamp = $row->updated_at ?? now();
                    $approved = $row->status === 'disetujui';
                    $items->push([
                        'type' => $approved ? 'success' : 'danger',
                        'icon' => $approved ? 'bi-patch-check' : 'bi-x-circle',
                        'title' => "Validasi {$src['label']} ".($approved ? 'Disetujui' : 'Ditolak'),
                        'text' => "Pengajuan {$src['label']} Anda telah ".($approved ? 'divalidasi & disetujui.' : 'ditolak oleh validator.'),
                        'url' => $biodataUrl,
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

        // Simpan sebagai array primitif murni agar aman terhadap unserialize allowed_classes=false di Laravel 13
        $plainItems = $sorted
            ->take($limit)
            ->map(static function (array $item): array {
                return [
                    'type' => (string) ($item['type'] ?? 'info'),
                    'icon' => (string) ($item['icon'] ?? 'bi-bell'),
                    'title' => (string) ($item['title'] ?? ''),
                    'text' => (string) ($item['text'] ?? ''),
                    'url' => (string) ($item['url'] ?? '#'),
                    'time' => (string) ($item['time'] ?? ''),
                    'timestamp_unix' => isset($item['timestamp']) && method_exists($item['timestamp'], 'getTimestamp')
                        ? (int) $item['timestamp']->getTimestamp()
                        : 0,
                    'unread' => (bool) ($item['unread'] ?? false),
                ];
            })
            ->values()
            ->all();

        return [
            'items' => $plainItems,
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
