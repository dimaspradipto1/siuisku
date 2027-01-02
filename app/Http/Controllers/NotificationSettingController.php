<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\NotificationSetting;
use App\Services\ExternalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    public function index(): View
    {
        $setting = NotificationSetting::current();

        return view('layouts.pages.pengaturan.notifikasi.index', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'wa_provider' => ['required', 'in:fonnte,wablas,custom'],
            'wa_endpoint' => ['nullable', 'url', 'max:255'],
            'wa_api_token' => ['nullable', 'string', 'max:500'],
        ], [
            'wa_endpoint.url' => 'URL Endpoint Gateway WhatsApp harus berupa URL yang valid (diawali https://).',
        ]);

        $setting = NotificationSetting::current();

        $updateData = [
            'wa_enabled' => $request->boolean('wa_enabled'),
            'wa_provider' => $validated['wa_provider'],
            'wa_endpoint' => filled($validated['wa_endpoint'] ?? null) ? trim((string) $validated['wa_endpoint']) : null,
            'email_enabled' => $request->boolean('email_enabled'),
            'notify_on_submit' => $request->boolean('notify_on_submit'),
            'notify_on_review' => $request->boolean('notify_on_review'),
        ];

        // Hanya ubah token jika diisi baru (atau jika checkbox hapus token dicentang)
        if ($request->boolean('clear_wa_token')) {
            $updateData['wa_api_token'] = null;
        } elseif (filled($validated['wa_api_token'] ?? null)) {
            $updateData['wa_api_token'] = trim((string) $validated['wa_api_token']);
        }

        $setting->update($updateData);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui pengaturan notifikasi eksternal',
            'WA: '.($setting->wa_enabled ? 'Aktif ('.$setting->wa_provider.')' : 'Nonaktif').', Email: '.($setting->email_enabled ? 'Aktif' : 'Nonaktif').'.',
            'info',
        );

        return redirect()
            ->route('pengaturan.notifikasi.index')
            ->with('success', 'Pengaturan notifikasi eksternal berhasil disimpan.');
    }

    public function test(Request $request, ExternalNotificationService $service): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:wa,email'],
            'target' => ['required', 'string', 'max:150'],
        ], [
            'target.required' => 'Nomor WhatsApp atau alamat email tujuan uji coba wajib diisi.',
        ]);

        $result = $service->sendTest($validated['channel'], trim($validated['target']));

        ActivityLog::record(
            Auth::user(),
            'system',
            'Uji coba notifikasi eksternal ('.strtoupper($validated['channel']).')',
            $result['message'],
            $result['ok'] ? 'success' : 'warning',
        );

        return redirect()
            ->route('pengaturan.notifikasi.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
