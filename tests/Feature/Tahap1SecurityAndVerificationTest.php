<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PeriodeCuti;
use App\Models\PeriodePayroll;
use App\Models\User;
use App\Services\HeaderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Tahap1SecurityAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_is_redirected_and_unlocked_after_strong_password(): void
    {
        $user = User::factory()->create([
            'username' => 'test_force_pwd_'.uniqid(),
            'roles' => 'staff',
            'password' => 'password',
            'must_change_password' => true,
        ]);

        // Mengakses dashboard harus diarahkan ke halaman ganti password wajib
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.force.edit'));

        // Halaman ganti password wajib bisa dibuka
        $this->actingAs($user)
            ->get(route('password.force.edit'))
            ->assertOk()
            ->assertSee('Wajib Ganti Password Baru');

        // Mencoba memakai password default lagi harus ditolak
        $this->actingAs($user)
            ->put(route('password.force.update'), [
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');

        // Mengisi password kuat >= 8 karakter harus berhasil dan membuka akses
        $this->actingAs($user)
            ->put(route('password.force.update'), [
                'password' => 'SiuiskuAman#2027',
                'password_confirmation' => 'SiuiskuAman#2027',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('SiuiskuAman#2027', $user->password));
    }

    public function test_public_qr_document_verification_works_for_cuti_and_slip_without_exposing_salary(): void
    {
        $user = User::factory()->create([
            'username' => 'test_qr_user_'.uniqid(),
            'roles' => 'staff',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nama' => 'Budi Verifikasi, S.Kom.',
            'nip' => '9988776655',
            'email' => $user->email,
        ]);
        $periodeCuti = PeriodeCuti::query()->first() ?? PeriodeCuti::create([
            'kode' => '2027-TEST',
            'nama' => 'Periode Cuti 2027',
            'tanggal_mulai' => '2027-01-01',
            'tanggal_selesai' => '2027-12-31',
        ]);
        $jenisCuti = JenisCuti::query()->first() ?? JenisCuti::create([
            'kode' => 'THN',
            'nama' => 'Tahunan',
            'standar_cuti' => 12,
        ]);

        $cuti = PengajuanCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'lama_cuti' => 2,
            'keperluan' => 'Urusan keluarga',
            'status' => PengajuanCuti::STATUS_DISETUJUI,
            'current_step' => 3,
            'total_steps' => 3,
        ]);

        $cutiToken = $cuti->ensureVerificationToken();
        $this->assertNotEmpty($cutiToken);

        // Tanpa login (guest), halaman verifikasi cuti mengembalikan 200 dan menampilkan data sah
        $this->get(route('dokumen.verify', ['type' => 'cuti', 'token' => $cutiToken]))
            ->assertOk()
            ->assertSee('DOKUMEN TERDAFTAR DI SISTEM RESMI')
            ->assertSee('Budi Verifikasi, S.Kom.');

        // Verifikasi Slip Gaji publik: tampilkan identitas, JANGAN tampilkan nominal take_home_pay
        $periodePayroll = PeriodePayroll::query()->first() ?? PeriodePayroll::create([
            'kode' => '2027-01',
            'bulan' => 1,
            'tahun' => 2027,
            'nama' => 'Payroll Januari 2027',
            'tanggal_mulai' => '2027-01-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'final',
        ]);

        $slip = PayrollItem::create([
            'periode_payroll_id' => $periodePayroll->id,
            'pegawai_id' => $pegawai->id,
            'nip' => '9988776655',
            'nama_pegawai' => 'Budi Verifikasi, S.Kom.',
            'unit_kerja_nama' => 'LPTI',
            'jabatan_nama' => 'Programmer',
            'gaji_pokok' => 7654321,
            'take_home_pay' => 8765432,
        ]);

        $slipToken = $slip->ensureVerificationToken();
        $this->get(route('dokumen.verify', ['type' => 'slip', 'token' => $slipToken]))
            ->assertOk()
            ->assertSee('DOKUMEN TERDAFTAR DI SISTEM RESMI')
            ->assertSee('Budi Verifikasi, S.Kom.')
            ->assertDontSee('8.765.432')
            ->assertDontSee('7.654.321');

        // Token palsu harus 404
        $this->get(route('dokumen.verify', ['type' => 'cuti', 'token' => 'tokenpalsutidakada1234567890']))
            ->assertNotFound()
            ->assertSee('DOKUMEN TIDAK DITEMUKAN');
    }

    public function test_notification_cache_version_increments_on_invalidation(): void
    {
        $before = HeaderNotificationService::cacheVersion();
        HeaderNotificationService::invalidateCache();
        $after = HeaderNotificationService::cacheVersion();

        $this->assertSame($before + 1, $after);
    }

    public function test_header_notification_cache_hit_returns_valid_arrays_under_file_cache(): void
    {
        config(['cache.default' => 'file']);

        $user = User::factory()->create([
            'username' => 'test_notif_cache_'.uniqid(),
            'roles' => 'staff',
        ]);

        $service = app(HeaderNotificationService::class);
        $first = $service->forUser($user, 8);
        $second = $service->forUser($user, 8);

        $this->assertIsInt($first['unread_count']);
        $this->assertIsInt($second['unread_count']);
        foreach ($second['items'] as $notif) {
            $this->assertIsArray($notif);
            $this->assertArrayHasKey('url', $notif);
            $this->assertArrayHasKey('unread', $notif);
        }
    }
}
