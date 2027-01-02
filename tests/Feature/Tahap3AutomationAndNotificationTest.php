<?php

namespace Tests\Feature;

use App\Models\NotificationSetting;
use App\Models\Pegawai;
use App\Models\User;
use App\Services\ExternalNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Tahap3AutomationAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_and_update_notification_settings(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_notif_'.uniqid(),
            'roles' => 'superadmin',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('pengaturan.notifikasi.index'))
            ->assertOk()
            ->assertSee('Pengaturan Notifikasi Eksternal');

        $this->actingAs($superAdmin)
            ->put(route('pengaturan.notifikasi.update'), [
                'wa_enabled' => '1',
                'wa_provider' => 'fonnte',
                'wa_endpoint' => 'https://api.fonnte.com/send',
                'wa_api_token' => 'secret-token-demo',
                'email_enabled' => '0',
                'notify_on_submit' => '1',
                'notify_on_review' => '1',
            ])
            ->assertRedirect(route('pengaturan.notifikasi.index'));

        $setting = NotificationSetting::current();
        $this->assertTrue($setting->wa_enabled);
        $this->assertSame('fonnte', $setting->wa_provider);
        $this->assertSame('secret-token-demo', $setting->wa_api_token);
    }

    public function test_external_notification_service_normalizes_phone_and_dispatches_wa_safely(): void
    {
        Http::fake([
            'api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $service = app(ExternalNotificationService::class);
        $this->assertSame('6281234567890', $service->normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePhone('+62 812 3456 7890'));

        NotificationSetting::current()->update([
            'wa_enabled' => true,
            'wa_provider' => 'fonnte',
            'wa_endpoint' => 'https://api.fonnte.com/send',
            'wa_api_token' => 'demo-token',
            'email_enabled' => false,
        ]);

        $user = User::factory()->create([
            'username' => 'staff_wa_'.uniqid(),
            'roles' => 'staff',
        ]);
        Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Staff Uji WA',
            'nip' => '5544332211',
            'no_hp_utama' => '081267273813',
            'email' => $user->email,
        ]);
        $user->load('pegawai');

        $res = $service->sendToUser($user, 'Test Subject', 'Halo uji coba SIUISKU');
        $this->assertTrue($res['wa']);
        $this->assertFalse($res['email']);

        Http::assertSent(fn ($req) => $req->url() === 'https://api.fonnte.com/send'
            && $req['target'] === '6281267273813');
    }

    public function test_auto_backup_artisan_command_creates_archive_with_retention(): void
    {
        $dir = storage_path('app/private/backups/auto');
        $beforeFiles = is_dir($dir) ? collect(File::files($dir))->map->getFilename()->all() : [];

        $this->artisan('siuisku:backup-auto', ['--keep' => 5])
            ->assertExitCode(0);

        $this->assertDirectoryExists($dir);
        $afterFiles = collect(File::files($dir))->map->getFilename()->all();
        $created = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertNotEmpty($created);

        // Bersihkan file backup hasil test agar workspace tetap bersih
        foreach ($created as $fname) {
            File::delete($dir.DIRECTORY_SEPARATOR.$fname);
        }
    }
}
