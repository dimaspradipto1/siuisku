<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\KeluargaPegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatHomebase;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPegawai;
use App\Models\RiwayatPekerjaan;
use App\Models\RiwayatPendidikanFormal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class HeaderNotificationService
{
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

        $readAtRaw = session('notifications_read_at');
        $readAt = $readAtRaw ? Carbon::parse($readAtRaw) : null;

        $items = collect();

        // 1. Pengajuan Cuti menunggu persetujuan
        if ($user->hasPermission('cuti.view') && Schema::hasTable('pengajuan_cutis') && Route::has('pengajuan-cuti.index')) {
            $pendingCuti = PengajuanCuti::query()
                ->with('pegawai:id,nama')
                ->where('status', PengajuanCuti::STATUS_DIAJUKAN)
                ->latest('updated_at')
                ->limit(5)
                ->get();

            foreach ($pendingCuti as $cuti) {
                $timestamp = $cuti->updated_at ?? $cuti->created_at ?? now();
                $items->push([
                    'type' => 'warning',
                    'icon' => 'bi-calendar-check',
                    'title' => 'Pengajuan Cuti Menunggu',
                    'text' => ($cuti->pegawai?->nama ?: 'Pegawai').' mengajukan cuti.',
                    'url' => route('pengajuan-cuti.index'),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        // 2. Pengajuan Izin menunggu persetujuan
        if ($user->hasPermission('cuti.view') && Schema::hasTable('pengajuan_izins') && Route::has('pengajuan-izin.index')) {
            $pendingIzin = PengajuanIzin::query()
                ->with('pegawai:id,nama')
                ->where('status', PengajuanIzin::STATUS_DIAJUKAN)
                ->latest('updated_at')
                ->limit(5)
                ->get();

            foreach ($pendingIzin as $izin) {
                $timestamp = $izin->updated_at ?? $izin->created_at ?? now();
                $items->push([
                    'type' => 'info',
                    'icon' => 'bi-clipboard-check',
                    'title' => 'Pengajuan Izin Menunggu',
                    'text' => ($izin->pegawai?->nama ?: 'Pegawai').' mengajukan izin.',
                    'url' => route('pengajuan-izin.index'),
                    'time' => $timestamp->diffForHumans(),
                    'timestamp' => $timestamp,
                    'unread' => $readAt === null || $timestamp->gt($readAt),
                ]);
            }
        }

        // 3. Ringkasan Validasi Data menunggu persetujuan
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

                $count = $source['model']::query()->where('status', 'diajukan')->count();
                if ($count > 0) {
                    $latest = $source['model']::query()
                        ->where('status', 'diajukan')
                        ->latest('updated_at')
                        ->value('updated_at');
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

        // 4. Aktivitas terbaru pengguna / sistem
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
}
