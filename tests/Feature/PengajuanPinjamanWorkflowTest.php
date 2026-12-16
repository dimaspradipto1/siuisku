<?php

namespace Tests\Feature;

use App\Models\JenisPinjaman;
use App\Models\JenisValidasi;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\PengajuanApprovalLog;
use App\Models\Permission;
use App\Models\PinjamanPegawai;
use App\Models\Role;
use App\Models\SettingValidasiStep;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use App\Services\HeaderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanPinjamanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_stage_pinjaman_workflow_from_staff_to_atasan_keuangan_and_wr2_activates_loan(): void
    {
        Storage::fake('local');

        $modul = Modul::create(['kode' => 'simpeg', 'nama' => 'SIM Kepegawaian', 'is_active' => true, 'urutan' => 1]);
        $unitA = UnitKerja::create(['kode' => 'LPTI', 'nama' => 'LPTI']);
        $unitB = UnitKerja::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $pValidasiView = Permission::firstOrCreate(['kode' => 'validasi.view'], ['modul_kode' => 'simpeg', 'menu' => 'Validasi', 'nama' => 'Lihat Validasi', 'aksi' => 'view']);
        $pValidasiApprove = Permission::firstOrCreate(['kode' => 'validasi.approve'], ['modul_kode' => 'simpeg', 'menu' => 'Validasi', 'nama' => 'Approve Validasi', 'aksi' => 'approve']);
        $pPayrollView = Permission::firstOrCreate(['kode' => 'payroll.view'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Lihat Payroll', 'aksi' => 'view']);
        $pPayrollProcess = Permission::firstOrCreate(['kode' => 'payroll.process'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Proses Payroll', 'aksi' => 'process']);
        $pPayrollApprove = Permission::firstOrCreate(['kode' => 'payroll.approve'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Approve Payroll', 'aksi' => 'approve']);

        $roleAtasan = Role::firstOrCreate(['kode' => 'kepala_lembaga'], ['nama' => 'Kepala Lembaga / Biro', 'scope' => 'unit']);
        $roleAtasan->permissions()->syncWithoutDetaching([$pValidasiView->id, $pValidasiApprove->id]);

        $roleKeuangan = Role::firstOrCreate(['kode' => 'keuangan_bauk'], ['nama' => 'Keuangan', 'scope' => 'universitas']);
        $roleKeuangan->permissions()->syncWithoutDetaching([$pPayrollView->id, $pPayrollProcess->id, $pPayrollApprove->id]);

        $roleWr2 = Role::firstOrCreate(['kode' => 'pimpinan_universitas'], ['nama' => 'Pimpinan Universitas', 'scope' => 'universitas']);
        $roleWr2->permissions()->syncWithoutDetaching([$pValidasiView->id, $pValidasiApprove->id]);

        $roleStaff = Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);

        // Configure 3-stage PNJ workflow
        $jv = JenisValidasi::create(['kode' => 'PNJ', 'nama' => 'Pengajuan Pinjaman Pegawai']);
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 1, 'nama' => 'Verifikasi Atasan Unit', 'role_id' => $roleAtasan->id]);
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 2, 'nama' => 'Verifikasi Keuangan (BAUK)', 'role_id' => $roleKeuangan->id]);
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 3, 'nama' => 'Persetujuan & Report WR II', 'role_id' => $roleWr2->id]);

        $staffUser = User::create(['name' => 'Staff A', 'username' => 'staffa', 'email' => 'staffa@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $atasanA = User::create(['name' => 'Kepala LPTI', 'username' => 'kalpti', 'email' => 'kalpti@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        $atasanB = User::create(['name' => 'Dekan FT', 'username' => 'dekanft', 'email' => 'dekanft@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        $keuanganUser = User::create(['name' => 'Kabid Keuangan', 'username' => 'keuangan', 'email' => 'keu@uis.ac.id', 'roles' => 'keuangan_bauk', 'password' => 'password']);
        $wr2User = User::create(['name' => 'Wakil Rektor II', 'username' => 'wr2', 'email' => 'wr2@uis.ac.id', 'roles' => 'pimpinan_universitas', 'password' => 'password']);

        UserRole::create(['user_id' => $staffUser->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $atasanA->id, 'role_id' => $roleAtasan->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $atasanB->id, 'role_id' => $roleAtasan->id, 'unit_kerja_id' => $unitB->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $keuanganUser->id, 'role_id' => $roleKeuangan->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $wr2User->id, 'role_id' => $roleWr2->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);

        $pegawaiA = Pegawai::create(['user_id' => $staffUser->id, 'unit_kerja_id' => $unitA->id, 'nip' => '111001', 'nama' => 'Staff A']);
        $jenis = JenisPinjaman::create(['kode' => 'P-YYS', 'nama' => 'Pinjaman Yayasan', 'maks_tenor_bulan' => 24, 'bunga_persen' => 0, 'is_active' => true]);

        // 1. Staff submits loan via Portal with optional PDF
        $pdf = UploadedFile::fake()->create('permohonan.pdf', 100, 'application/pdf');
        $this->actingAs($staffUser)
            ->post(route('portal.pinjaman.store'), [
                'jenis_pinjaman_id' => $jenis->id,
                'pokok_pinjaman' => 6000000,
                'tenor_bulan' => 12,
                'mulai_potong_periode' => '2027-01',
                'catatan' => 'Biaya pendidikan anak',
                'dokumen' => $pdf,
            ])
            ->assertRedirect(route('portal.pinjaman'));

        $pinj = PinjamanPegawai::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertSame(PinjamanPegawai::STATUS_DIAJUKAN, $pinj->status);
        $this->assertSame(1, $pinj->current_step);
        $this->assertSame(3, $pinj->total_steps);
        $this->assertSame(500000, $pinj->cicilan_per_bulan);
        Storage::disk('local')->assertExists($pinj->dokumen_path);

        // Notification check at Tahap 1: Atasan Unit A sees it, Atasan Unit B & Keuangan do NOT
        $notifService = app(HeaderNotificationService::class);
        $this->assertTrue(
            $notifService->forUser($atasanA)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap 1/3)'))
        );
        $this->assertFalse(
            $notifService->forUser($atasanB)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman'))
        );
        $this->assertFalse(
            $notifService->forUser($keuanganUser)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman'))
        );

        // 2. Unit B leader & Keuangan CANNOT approve at Tahap 1
        $this->actingAs($atasanB)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui'])->assertSessionHasErrors('selected_ids');
        $this->actingAs($keuanganUser)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui'])->assertSessionHasErrors('selected_ids');

        // 3. Stage 1: Unit A leader approves -> advances to Tahap 2/3
        $this->actingAs($atasanA)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui', 'catatan_validasi' => 'Direkomendasikan'])->assertRedirect();
        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_DIAJUKAN, $pinj->status);
        $this->assertSame(2, $pinj->current_step);

        // Notification check: Keuangan sees Tahap 2/3, Unit Leader no longer sees Tahap 1, Staff sees Tahap 1/3 passed!
        $this->assertTrue(
            $notifService->forUser($keuanganUser)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap 2/3)'))
        );
        $this->assertFalse(
            $notifService->forUser($atasanA)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap'))
        );
        $this->assertTrue(
            $notifService->forUser($staffUser)['items']->contains(fn ($n) => $n['title'] === 'Pinjaman Lolos Tahap 1/3')
        );

        // 4. Stage 2: Keuangan verifies -> advances to Tahap 3/3 (WR II)
        $this->actingAs($keuanganUser)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui', 'catatan_validasi' => 'Layak secara THP'])->assertRedirect();
        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_DIAJUKAN, $pinj->status);
        $this->assertSame(3, $pinj->current_step);

        // Notification check: WR II sees Tahap 3/3
        $this->assertTrue(
            $notifService->forUser($wr2User)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap 3/3)'))
        );

        // 5. Stage 3: WR II views report, exports Excel, and approves final -> status becomes AKTIF!
        $this->actingAs($wr2User)->get(route('pengajuan-pinjaman.index'))->assertOk()->assertSee('Staff A');
        $this->actingAs($wr2User)->get(route('pengajuan-pinjaman.export'))->assertOk();
        $this->actingAs($wr2User)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui', 'catatan_validasi' => 'Disetujui cair'])->assertRedirect();

        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_AKTIF, $pinj->status);
        $this->assertSame(3, PengajuanApprovalLog::where('approvable_id', $pinj->id)->count());

        // Notification check: Staff receives approved notification
        $this->assertTrue(
            $notifService->forUser($staffUser)['items']->contains(fn ($n) => $n['title'] === 'Pengajuan Pinjaman Disetujui')
        );
    }

    public function test_unit_leader_sees_and_approves_loan_when_staff_unit_is_only_on_user_roles(): void
    {
        $modul = Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true]);
        $unitLpti = UnitKerja::create(['kode' => 'LPTI-T', 'nama' => 'LPTI Test', 'jenis' => 'lembaga', 'urutan' => 1]);
        $unitOther = UnitKerja::create(['kode' => 'FT-T', 'nama' => 'FT Test', 'jenis' => 'fakultas', 'urutan' => 2]);

        $pValidasiView = Permission::firstOrCreate(['kode' => 'validasi.view'], ['nama' => 'Lihat Validasi', 'modul_kode' => 'simpeg', 'menu' => 'Validasi', 'aksi' => 'view']);
        $pValidasiApprove = Permission::firstOrCreate(['kode' => 'validasi.approve'], ['nama' => 'Approve Validasi', 'modul_kode' => 'simpeg', 'menu' => 'Validasi', 'aksi' => 'approve']);

        $roleAtasan = Role::firstOrCreate(['kode' => 'kepala_lembaga'], ['nama' => 'Kepala Lembaga / Biro', 'scope' => 'unit']);
        $roleAtasan->permissions()->syncWithoutDetaching([$pValidasiView->id, $pValidasiApprove->id]);
        $roleStaff = Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);

        $jv = JenisValidasi::firstOrCreate(['kode' => 'PNJ'], ['nama' => 'Pengajuan Pinjaman Pegawai']);
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 1, 'nama' => 'Verifikasi Atasan Unit', 'role_id' => $roleAtasan->id]);

        $staffUser = User::create(['name' => 'Staff LPTI', 'username' => 'stafflpti', 'email' => 'stafflpti@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $kepalaLpti = User::create(['name' => 'Kepala LPTI', 'username' => 'kalptitest', 'email' => 'kalptitest@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);

        UserRole::create(['user_id' => $staffUser->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitLpti->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $kepalaLpti->id, 'role_id' => $roleAtasan->id, 'unit_kerja_id' => $unitLpti->id, 'modul_id' => $modul->id]);

        // Pegawai record has DIFFERENT/NULL unit_kerja_id, while user_roles has LPTI
        $pegawai = Pegawai::create(['user_id' => $staffUser->id, 'unit_kerja_id' => $unitOther->id, 'nip' => '999001', 'nama' => 'Staff LPTI']);
        $jenis = JenisPinjaman::create(['kode' => 'P-TEST', 'nama' => 'Pinjaman Test', 'maks_tenor_bulan' => 12, 'bunga_persen' => 0, 'is_active' => true]);

        $this->actingAs($staffUser)->post(route('portal.pinjaman.store'), [
            'jenis_pinjaman_id' => $jenis->id,
            'pokok_pinjaman' => 2000000,
            'tenor_bulan' => 6,
            'mulai_potong_periode' => '2027-01',
            'catatan' => 'Keperluan mendesak',
        ])->assertRedirect(route('portal.pinjaman'));

        $pinj = PinjamanPegawai::where('pegawai_id', $pegawai->id)->firstOrFail();

        // Kepala LPTI MUST see it in index, notification, and be able to approve!
        $this->actingAs($kepalaLpti)->get(route('pengajuan-pinjaman.index'))->assertOk()->assertSee('Staff LPTI');
        $this->assertTrue(
            app(HeaderNotificationService::class)->forUser($kepalaLpti)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman'))
        );
        $this->actingAs($kepalaLpti)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui'])->assertRedirect();
        $this->assertSame(PinjamanPegawai::STATUS_AKTIF, $pinj->fresh()->status);
    }
}
