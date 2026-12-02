<?php

namespace App\Http\Controllers;

use App\Services\HeaderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, HeaderNotificationService $service): View
    {
        $data = $service->forUser($request->user(), 50);

        return view('layouts.pages.notifications.index', [
            'notifications' => $data['items'],
            'unreadCount' => $data['unread_count'],
        ]);
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->put('notifications_read_at', now()->toIso8601String());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
