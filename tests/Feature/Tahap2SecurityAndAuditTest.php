<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\PeriodePayroll;
use App\Models\PresensiMesin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Tahap2SecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        $username = 'brute_test_'.uniqid();
        $user = User::factory()->create([
            'username' => $username,
            'roles' => 'staff',
            'password' => 'SiuiskuAman#2027',
        ]);

        $throttleKey = strtolower($username).'|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('loginproses'), [
                'login' => $username,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('login');
        }

        // Percobaan ke-6 harus terkena rate limit dan dicatat di ActivityLog
        $this->post(route('loginproses'), [
            'login' => $username,
            'password' => 'salah-terus',
        ])->assertSessionHasErrors('login');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'category' => 'security',
            'title' => 'Login diblokir sementara (Rate Limit)',
        ]);

        RateLimiter::clear($throttleKey);
    }

    public function test_super_admin_can_view_global_audit_trail_and_revoke_sessions(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_audit_'.uniqid(),
            'roles' => 'superadmin',
        ]);
        $staff = User::factory()->create([
            'username' => 'staff_audit_'.uniqid(),
            'roles' => 'staff',
        ]);

        ActivityLog::record($staff, 'security', 'Aksi Kritis Staff', 'Menguji audit global.', 'warning');

        // Super admin bisa melihat log staff lain pada scope=all
        $this->actingAs($superAdmin)
            ->get(route('activity.index', ['scope' => 'all']))
            ->assertOk()
            ->assertSee('Global Security Audit Trail')
            ->assertSee('Aksi Kritis Staff');

        // Export CSV global sukses
        $this->actingAs($superAdmin)
            ->get(route('activity.export', ['scope' => 'all']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Revoke other sessions bekerja dan mencatat security log
        $this->actingAs($superAdmin)
            ->post(route('activity.revoke-other-sessions'))
            ->assertRedirect(route('activity.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'category' => 'security',
            'title' => 'Memutus sesi perangkat lain',
        ]);
    }

    public function test_backup_page_shows_system_health_and_sla_diagnostics(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_health_'.uniqid(),
            'roles' => 'superadmin',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('pengaturan.backup.index'))
            ->assertOk()
            ->assertSee('Akun Password Default')
            ->assertSee('Status Storage Symlink')
            ->assertSee('Alert Keamanan (24 Jam)');
    }

    public function test_super_admin_can_delete_cuti_izin_presensi_mesin_and_payroll_item_while_staff_is_forbidden(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_del_'.uniqid(),
            'roles' => 'superadmin',
        ]);
        $staff = User::factory()->create([
            'username' => 'staff_del_'.uniqid(),
            'roles' => 'staff',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nama' => 'Pegawai Uji Hapus',
            'nip' => '1122334455',
            'email' => $staff->email,
        ]);

        $periodeCuti = PeriodeCuti::create([
            'kode' => '2027-DEL',
            'nama' => 'Periode Cuti 2027',
            'tanggal_mulai' => '2027-01-01',
            'tanggal_selesai' => '2027-12-31',
        ]);
        $jenisCuti = JenisCuti::create(['kode' => 'TDEL', 'nama' => 'Tahunan', 'standar_cuti' => 12]);
        $cuti = PengajuanCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-02-02',
            'lama_cuti' => 2,
            'keperluan' => 'Tes hapus',
            'status' => PengajuanCuti::STATUS_DISETUJUI,
        ]);

        $jenisIzin = JenisIzin::create(['kode' => 'IDEL', 'nama' => 'Izin Khusus', 'potong_cuti' => false]);
        $izin = PengajuanIzin::create([
            'pegawai_id' => $pegawai->id,
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-01',
            'lama_izin' => 1,
            'keterangan' => 'Tes hapus izin',
            'status' => PengajuanIzin::STATUS_DISETUJUI,
        ]);

        $periodePayroll = PeriodePayroll::create([
            'kode' => '2027-02',
            'bulan' => 2,
            'tahun' => 2027,
            'nama' => 'Payroll Feb 2027',
            'tanggal_mulai' => '2027-01-25',
            'tanggal_selesai' => '2027-02-25',
            'status' => 'final',
        ]);
        $payrollItem = PayrollItem::create([
            'periode_payroll_id' => $periodePayroll->id,
            'pegawai_id' => $pegawai->id,
            'nip' => '1122334455',
            'nama_pegawai' => 'Pegawai Uji Hapus',
            'take_home_pay' => 5000000,
        ]);

        $mesin = PresensiMesin::create([
            'finger_id' => '999',
            'nama_pegawai' => 'Pegawai Uji Hapus',
            'tanggal_absensi' => '2027-02-10',
            'jam_absensi' => '08:00:00',
            'source_hash' => sha1('999|2027-02-10|08:00:00'),
        ]);

        // Non-superadmin dilarang menghapus
        $this->actingAs($staff)->delete(route('pengajuan-cuti.destroy', $cuti))->assertForbidden();
        $this->actingAs($staff)->delete(route('pengajuan-izin.destroy', $izin))->assertForbidden();

        // Super Admin dapat menghapus semua data tersebut
        $this->actingAs($superAdmin)->delete(route('pengajuan-cuti.destroy', $cuti))->assertRedirect();
        $this->actingAs($superAdmin)->delete(route('pengajuan-izin.destroy', $izin))->assertRedirect();
        $this->actingAs($superAdmin)->delete(route('proses-payroll.item.destroy', $payrollItem))->assertRedirect();
        $this->actingAs($superAdmin)->delete(route('presensi-mesin.destroy'), [
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-02-28',
        ])->assertRedirect();

        $this->assertDatabaseMissing('pengajuan_cutis', ['id' => $cuti->id]);
        $this->assertDatabaseMissing('pengajuan_izins', ['id' => $izin->id]);
        $this->assertDatabaseMissing('payroll_items', ['id' => $payrollItem->id]);
        $this->assertDatabaseMissing('presensi_mesins', ['id' => $mesin->id]);
    }
}
