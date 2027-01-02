<?php

namespace App\Services;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ExternalNotificationService
{
    public function normalizePhone(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (! is_string($digits) || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Kirim notifikasi eksternal (WhatsApp &/atau Email) secara fail-safe.
     * Tidak pernah melempar exception agar transaksi utama (Cuti/Izin/Pinjaman) tidak terganggu.
     *
     * @return array{wa: bool, email: bool}
     */
    public function sendToUser(?User $recipient, string $subject, string $message): array
    {
        $result = ['wa' => false, 'email' => false];
        if (! $recipient) {
            return $result;
        }

        $setting = NotificationSetting::current();
        if (! $setting->wa_enabled && ! $setting->email_enabled) {
            return $result;
        }

        if ($setting->wa_enabled && filled($setting->wa_api_token)) {
            $phone = $this->normalizePhone(
                $recipient->pegawai?->no_hp_utama ?: $recipient->pegawai?->no_telepon
            );
            if ($phone !== null) {
                $result['wa'] = $this->dispatchWhatsApp($setting, $phone, $message);
            }
        }

        if ($setting->email_enabled && filled($recipient->email)) {
            $result['email'] = $this->dispatchEmail($recipient->email, $subject, $message);
        }

        return $result;
    }

    public function notifySubmission(string $jenisDokumen, string $namaPemohon, string $ringkasan, ?User $approver): void
    {
        $setting = NotificationSetting::current();
        if (! $setting->notify_on_submit || (! $setting->wa_enabled && ! $setting->email_enabled)) {
            return;
        }

        $subject = "[SIUISKU] Pengajuan {$jenisDokumen} Baru — {$namaPemohon}";
        $body = "*SIUISKU — Universitas Ibnu Sina Batam*\n\n"
            ."Ada pengajuan *{$jenisDokumen}* baru yang menunggu persetujuan Anda:\n"
            ."• Pemohon: {$namaPemohon}\n"
            ."• Detail: {$ringkasan}\n\n"
            .'Silakan login ke '.url('/').' untuk memproses pengajuan.';

        $this->sendToUser($approver, $subject, $body);
    }

    public function notifyDecision(
        string $jenisDokumen,
        string $statusText,
        string $validatorName,
        ?string $catatan,
        ?User $pemohon,
    ): void {
        $setting = NotificationSetting::current();
        if (! $setting->notify_on_review || (! $setting->wa_enabled && ! $setting->email_enabled)) {
            return;
        }

        $subject = "[SIUISKU] Status {$jenisDokumen}: {$statusText}";
        $body = "*SIUISKU — Universitas Ibnu Sina Batam*\n\n"
            ."Pembaruan status pengajuan *{$jenisDokumen}* Anda:\n"
            ."• Status: *{$statusText}*\n"
            ."• Diproses oleh: {$validatorName}\n"
            .(filled($catatan) ? "• Catatan: {$catatan}\n" : '')
            ."\nSilakan cek detail di ".url('/').'.';

        $this->sendToUser($pemohon, $subject, $body);
    }

    /**
     * @return array{ok: bool, channel: string, message: string}
     */
    public function sendTest(string $channel, string $target): array
    {
        $setting = NotificationSetting::current();
        $msg = "*[TEST SIUISKU]*\nNotifikasi eksternal SIUISKU Universitas Ibnu Sina Batam berhasil terhubung pada "
            .now('Asia/Jakarta')->format('d/m/Y H:i').' WIB.';

        if ($channel === 'wa') {
            $phone = $this->normalizePhone($target);
            if ($phone === null) {
                return ['ok' => false, 'channel' => 'wa', 'message' => 'Nomor WhatsApp tujuan tidak valid.'];
            }
            if (! filled($setting->wa_api_token)) {
                return ['ok' => false, 'channel' => 'wa', 'message' => 'API Token WhatsApp belum diisi.'];
            }

            $ok = $this->dispatchWhatsApp($setting, $phone, $msg);

            return [
                'ok' => $ok,
                'channel' => 'wa',
                'message' => $ok
                    ? "Pesan uji coba WhatsApp berhasil dikirim ke {$phone}."
                    : 'Gagal mengirim pesan WhatsApp. Periksa endpoint dan API token gateway.',
            ];
        }

        if (! filter_var($target, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'channel' => 'email', 'message' => 'Alamat email tujuan tidak valid.'];
        }

        $ok = $this->dispatchEmail($target, '[TEST SIUISKU] Uji Koneksi Notifikasi Email', $msg);

        return [
            'ok' => $ok,
            'channel' => 'email',
            'message' => $ok
                ? "Email uji coba berhasil dikirim ke {$target}."
                : 'Gagal mengirim email. Periksa konfigurasi MAIL_* pada .env server.',
        ];
    }

    private function dispatchWhatsApp(NotificationSetting $setting, string $phone, string $message): bool
    {
        try {
            $provider = strtolower((string) ($setting->wa_provider ?: 'fonnte'));
            $endpoint = trim((string) ($setting->wa_endpoint ?: ''));

            if ($endpoint === '') {
                $endpoint = match ($provider) {
                    'wablas' => 'https://pati.wablas.com/api/send-message',
                    default => 'https://api.fonnte.com/send',
                };
            }

            $token = trim((string) $setting->wa_api_token);

            $response = match ($provider) {
                'wablas' => Http::timeout(5)
                    ->withHeaders(['Authorization' => $token])
                    ->asForm()
                    ->post($endpoint, ['phone' => $phone, 'message' => $message]),
                'custom' => Http::timeout(5)
                    ->withToken($token)
                    ->post($endpoint, ['phone' => $phone, 'message' => $message]),
                default => Http::timeout(5)
                    ->withHeaders(['Authorization' => $token])
                    ->asForm()
                    ->post($endpoint, ['target' => $phone, 'message' => $message]),
            };

            if (! $response->successful()) {
                Log::warning('WhatsApp gateway returned non-2xx', [
                    'provider' => $provider,
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('WhatsApp notification dispatch failed: '.$e->getMessage());

            return false;
        }
    }

    private function dispatchEmail(string $email, string $subject, string $body): bool
    {
        try {
            Mail::raw(strip_tags($body), function ($mail) use ($email, $subject): void {
                $mail->to($email)->subject($subject);
            });

            return true;
        } catch (Throwable $e) {
            Log::warning('Email notification dispatch failed: '.$e->getMessage());

            return false;
        }
    }
}
