<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isSuperAdmin = $user->isSuperAdmin();
        $scope = ($isSuperAdmin && $request->query('scope') === 'all') ? 'all' : 'mine';
        $selectedCategory = $request->query('category');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = ActivityLog::query()
            ->with('user:id,name,username')
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->latest();

        $allLogs = (clone $baseQuery)->limit(500)->get();

        $loginCount = $allLogs->where('category', 'auth')->where('type', 'accent')->count();
        $securityCount = $allLogs->where('category', 'security')->count();
        $changeCount = $allLogs->whereIn('category', ['profile', 'system'])->count();
        $failedCount = $allLogs->where('type', 'danger')->count();

        if (filled($selectedCategory)) {
            $baseQuery->where('category', $selectedCategory);
        }

        $logs = $baseQuery->limit(150)->get();

        $groupedLogs = $logs->groupBy(function (ActivityLog $log): string {
            if ($log->created_at->isToday()) {
                return 'Hari Ini';
            }

            if ($log->created_at->isYesterday()) {
                return 'Kemarin';
            }

            return $log->created_at->translatedFormat('d F Y');
        });

        $currentSessionId = $request->session()->getId();
        $sessions = collect();

        if (Schema::hasTable('sessions')) {
            $sessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->limit(5)
                ->get()
                ->map(function (object $session) use ($currentSessionId): array {
                    $parsed = ActivityLog::parseUserAgent($session->user_agent ?? '');

                    return [
                        'name' => $parsed['label'],
                        'icon' => $parsed['icon'],
                        'ip' => $session->ip_address ?: '127.0.0.1',
                        'is_current' => $session->id === $currentSessionId,
                        'last_active' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    ];
                });
        }

        if ($sessions->isEmpty()) {
            $parsed = ActivityLog::parseUserAgent($request->userAgent());
            $sessions = collect([[
                'name' => $parsed['label'],
                'icon' => $parsed['icon'],
                'ip' => $request->ip() ?: '127.0.0.1',
                'is_current' => true,
                'last_active' => 'Aktif sekarang',
            ]]);
        }

        return view('layouts.pages.activity.index', compact(
            'user',
            'isSuperAdmin',
            'scope',
            'search',
            'groupedLogs',
            'selectedCategory',
            'loginCount',
            'securityCount',
            'changeCount',
            'failedCount',
            'sessions',
        ));
    }

    public function revokeOtherSessions(Request $request)
    {
        $user = Auth::user();
        $currentSessionId = $request->session()->getId();
        $revoked = 0;

        if (Schema::hasTable('sessions')) {
            $revoked = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        ActivityLog::record(
            $user,
            'security',
            'Memutus sesi perangkat lain',
            "Berhasil memutus {$revoked} sesi perangkat lain yang aktif.",
            'warning',
        );

        return redirect()
            ->route('activity.index')
            ->with('success', $revoked > 0
                ? "{$revoked} sesi perangkat lain berhasil diputus."
                : 'Tidak ada sesi perangkat lain yang sedang aktif.');
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $scope = ($user->isSuperAdmin() && $request->query('scope') === 'all') ? 'all' : 'mine';
        $selectedCategory = $request->query('category');

        $logs = ActivityLog::query()
            ->with('user:id,name,username')
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when(filled($selectedCategory), fn ($q) => $q->where('category', $selectedCategory))
            ->latest()
            ->limit(2000)
            ->get();

        $prefix = $scope === 'all' ? 'audit-global' : 'activity-log-'.$user->username;
        $filename = $prefix.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs, $scope): void {
            $handle = fopen('php://output', 'w');
            $headers = $scope === 'all'
                ? ['Waktu', 'Pengguna', 'Username', 'Kategori', 'Tipe', 'Aktivitas', 'Keterangan', 'IP Address']
                : ['Waktu', 'Kategori', 'Aktivitas', 'Keterangan', 'IP Address'];
            fputcsv($handle, $headers);

            foreach ($logs as $log) {
                $row = $scope === 'all'
                    ? [
                        $log->created_at?->format('Y-m-d H:i:s'),
                        $log->user?->name ?: '-',
                        $log->user?->username ?: '-',
                        $log->category,
                        $log->type,
                        $log->title,
                        $log->description,
                        $log->ip_address,
                    ]
                    : [
                        $log->created_at?->format('Y-m-d H:i:s'),
                        $log->category,
                        $log->title,
                        $log->description,
                        $log->ip_address,
                    ];
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
