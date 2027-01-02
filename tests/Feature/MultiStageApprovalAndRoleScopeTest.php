<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\JenisValidasi;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\PengajuanApprovalLog;
use App\Models\PengajuanCuti;
use App\Models\Permission;
use App\Models\PeriodeCuti;
use App\Models\Role;
use App\Models\SettingValidasiStep;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiStageApprovalAndRoleScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_multistage_cuti_approval_enforces_unit_scope_step_order_and_logs_history(): void
    {
        Storage::fake('local');

        $modul = Modul::create([
            'kode' => 'simpeg',
            'nama' => 'SIM Kepegawaian',
            'is_active' => true,
            'urutan' => 1,
        ]);

        $unitA = UnitKerja::create(['kode' => 'LPTI', 'nama' => 'LPTI']);
        $unitB = UnitKerja::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $permCutiView = Permission::create(['modul_kode' => 'simpeg', 'menu' => 'Cuti', 'kode' => 'cuti.view', 'nama' => 'Lihat Cuti', 'aksi' => 'view']);
        $permCutiApprove = Permission::create(['modul_kode' => 'simpeg', 'menu' => 'Cuti', 'kode' => 'cuti.approve', 'nama' => 'Approve Cuti', 'aksi' => 'approve']);
        $permPegawaiView = Permission::create(['modul_kode' => 'simpeg', 'menu' => 'Pegawai', 'kode' => 'pegawai.view', 'nama' => 'Lihat Pegawai', 'aksi' => 'view']);

        $roleKepala = Role::create(['kode' => 'kepala_lembaga', 'nama' => 'Kepala Lembaga', 'scope' => 'unit']);
        $roleKepala->permissions()->attach([$permCutiView->id, $permCutiApprove->id, $permPegawaiView->id]);

        $roleAdmin = Role::create(['kode' => 'admin_kepegawaian', 'nama' => 'Admin Kepegawaian', 'scope' => 'universitas']);
        $roleAdmin->permissions()->attach([$permCutiView->id, $permCutiApprove->id, $permPegawaiView->id]);

        $roleStaff = Role::create(['kode' => 'staff', 'nama' => 'Staff', 'scope' => 'self']);
        $roleStaff->permissions()->attach([$permCutiView->id]);

        // Configure 2-stage validation for Cuti (C)
        $jenisValidasi = JenisValidasi::create(['kode' => 'C', 'nama' => 'Pengajuan Cuti']);
        SettingValidasiStep::create([
            'jenis_validasi_id' => $jenisValidasi->id,
            'urutan' => 1,
            'nama' => 'Validasi Atasan Langsung',
            'role_id' => $roleKepala->id,
        ]);
        SettingValidasiStep::create([
            'jenis_validasi_id' => $jenisValidasi->id,
            'urutan' => 2,
            'nama' => 'Validasi Admin Kepegawaian',
            'role_id' => $roleAdmin->id,
        ]);

        $staffUser = User::create(['name' => 'Staff A', 'username' => 'staffa', 'email' => 'staffa@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $leaderA = User::create(['name' => 'Kepala LPTI', 'username' => 'kalpti', 'email' => 'kalpti@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        $leaderB = User::create(['name' => 'Dekan FT', 'username' => 'dekanft', 'email' => 'dekanft@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        $adminUser = User::create(['name' => 'Admin HR', 'username' => 'adminhr', 'email' => 'adminhr@uis.ac.id', 'roles' => 'admin_kepegawaian', 'password' => 'password']);

        UserRole::create(['user_id' => $staffUser->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $leaderA->id, 'role_id' => $roleKepala->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $leaderB->id, 'role_id' => $roleKepala->id, 'unit_kerja_id' => $unitB->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $adminUser->id, 'role_id' => $roleAdmin->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);

        $pegawaiA = Pegawai::create([
            'user_id' => $staffUser->id,
            'unit_kerja_id' => $unitA->id,
            'nip' => '111001',
            'nama' => 'Staff A',
        ]);

        PeriodeCuti::create([
            'kode' => 'PC-2026',
            'nama' => 'Periode Cuti 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        $jenisCuti = JenisCuti::create([
            'kode' => 'CT-IZN',
            'nama' => 'Cuti Melahirkan',
            'standar_cuti' => 0,
        ]);

        // 1. Staff A submits cuti via Portal with PDF (Mon 14 Dec to Wed 16 Dec 2026 = 3 working days)
        $pdf = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');
        $fakeSig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $this->actingAs($staffUser)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-14',
                'tanggal_selesai' => '2026-12-16',
                'alasan' => 'Cuti bersalin',
                'alamat_tujuan' => 'Batam Center',
                'no_hp_selama' => '081234567890',
                'ttd_pemohon' => $fakeSig,
                'dokumen' => $pdf,
            ])
            ->assertRedirect(route('portal.cuti'));

        $pengajuan = PengajuanCuti::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertSame(3, $pengajuan->lama_cuti);
        $this->assertSame(1, $pengajuan->current_step);
        $this->assertSame(2, $pengajuan->total_steps);
        $this->assertNotNull($pengajuan->dokumen_path);
        Storage::disk('local')->assertExists($pengajuan->dokumen_path);

        // 2. Overlapping submission via Portal is blocked AND orphan PDF is cleaned up
        $pdfDup = UploadedFile::fake()->create('dup.pdf', 80, 'application/pdf');
        $this->actingAs($staffUser)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-15',
                'tanggal_selesai' => '2026-12-17',
                'alasan' => 'Tumpang tindih',
                'alamat_tujuan' => 'Batam Center',
                'no_hp_selama' => '081234567890',
                'ttd_pemohon' => $fakeSig,
                'dokumen' => $pdfDup,
            ])
            ->assertSessionHasErrors('tanggal_mulai');
        $this->assertCount(1, Storage::disk('local')->files("cuti/{$pegawaiA->id}"));

        // 3. Leader from Unit B CANNOT view Staff A's PDF (403) and CANNOT approve Staff A's cuti
        $this->actingAs($leaderB)->get(route('portal.cuti.dokumen', $pengajuan))->assertForbidden();
        $this->actingAs($leaderB)
            ->post(route('pengajuan-cuti.review'), [
                'selected_ids' => [$pengajuan->id],
                'action' => PengajuanCuti::STATUS_DISETUJUI,
            ])
            ->assertSessionHasErrors('selected_ids');

        // 4. Admin Kepegawaian CANNOT skip Tahap 1 while current_step = 1
        $this->actingAs($adminUser)
            ->post(route('pengajuan-cuti.review'), [
                'selected_ids' => [$pengajuan->id],
                'action' => PengajuanCuti::STATUS_DISETUJUI,
            ])
            ->assertSessionHasErrors('selected_ids');

        // 5. Leader from Unit A CAN view PDF and approves Tahap 1 -> advances to Tahap 2 (still diajukan)
        $this->actingAs($leaderA)->get(route('portal.cuti.dokumen', $pengajuan))->assertOk();
        $this->actingAs($leaderA)
            ->post(route('pengajuan-cuti.review'), [
                'selected_ids' => [$pengajuan->id],
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'catatan_validasi' => 'Disetujui Kepala LPTI',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pengajuan->status);
        $this->assertSame(2, $pengajuan->current_step);
        $this->assertSame('Diajukan (Tahap 2/2)', $pengajuan->statusLabel());

        // 6. Admin Kepegawaian approves Tahap 2 -> final disetujui + 2 audit logs recorded
        $this->actingAs($adminUser)
            ->post(route('pengajuan-cuti.review'), [
                'selected_ids' => [$pengajuan->id],
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'catatan_validasi' => 'Disetujui Admin HR',
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_DISETUJUI, $pengajuan->status);
        $this->assertSame(2, PengajuanApprovalLog::where('approvable_id', $pengajuan->id)->count());

        // 7. Unit leader Dashboard & Data Pegawai strict unit scoping (no university payroll, no other unit staff)
        $pegawaiB = Pegawai::create([
            'unit_kerja_id' => $unitB->id,
            'nip' => '222002',
            'nama' => 'Staff Unit B',
        ]);

        $this->actingAs($leaderA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Kepala Lembaga')
            ->assertSee('Total Staff di Unit Anda')
            ->assertDontSee('Dashboard Admin Kepegawaian')
            ->assertDontSee('Proses Payroll')
            ->assertDontSee('Total THP');

        $this->actingAs($leaderA)->get(route('pegawai.show', $pegawaiA))->assertOk();
        $this->actingAs($leaderA)->get(route('pegawai.show', $pegawaiB))->assertForbidden();
    }
}
