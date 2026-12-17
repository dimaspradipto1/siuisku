<?php

namespace Tests\Feature;

use App\Models\InsentifPanitia;
use App\Models\JenisPinjaman;
use App\Models\JenisValidasi;
use App\Models\Modul;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PeriodePayroll;
use App\Models\PengajuanApprovalLog;
use App\Models\Permission;
use App\Models\PinjamanPegawai;
use App\Models\PinjamanPembayaran;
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

    private function seedTwoStageContext(): array
    {
        $modul = Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true, 'urutan' => 1]);
        $unitA = UnitKerja::firstOrCreate(['kode' => 'LPTI'], ['nama' => 'LPTI']);

        $pValidasiView = Permission::firstOrCreate(['kode' => 'validasi.view'], ['modul_kode' => 'simpeg', 'menu' => 'Validasi', 'nama' => 'Lihat Validasi', 'aksi' => 'view']);
        $pValidasiApprove = Permission::firstOrCreate(['kode' => 'validasi.approve'], ['modul_kode' => 'simpeg', 'menu' => 'Validasi', 'nama' => 'Approve Validasi', 'aksi' => 'approve']);
        $pPayrollView = Permission::firstOrCreate(['kode' => 'payroll.view'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Lihat Payroll', 'aksi' => 'view']);
        $pPayrollProcess = Permission::firstOrCreate(['kode' => 'payroll.process'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Proses Payroll', 'aksi' => 'process']);
        $pPayrollApprove = Permission::firstOrCreate(['kode' => 'payroll.approve'], ['modul_kode' => 'simpeg', 'menu' => 'Payroll', 'nama' => 'Approve Payroll', 'aksi' => 'approve']);

        $roleKeuangan = Role::firstOrCreate(['kode' => 'keuangan_bauk'], ['nama' => 'Keuangan', 'scope' => 'universitas']);
        $roleKeuangan->permissions()->syncWithoutDetaching([$pPayrollView->id, $pPayrollProcess->id, $pPayrollApprove->id]);

        $roleWr2 = Role::firstOrCreate(['kode' => 'pimpinan_universitas'], ['nama' => 'Pimpinan Universitas', 'scope' => 'universitas']);
        $roleWr2->permissions()->syncWithoutDetaching([$pValidasiView->id, $pValidasiApprove->id]);

        $roleStaff = Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);

        // 2-stage PNJ workflow: Tahap 1 Keuangan -> Tahap 2 WR II
        $jv = JenisValidasi::firstOrCreate(['kode' => 'PNJ'], ['nama' => 'Pengajuan Pinjaman Pegawai']);
        SettingValidasiStep::where('jenis_validasi_id', $jv->id)->delete();
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 1, 'nama' => 'Verifikasi Keuangan', 'role_id' => $roleKeuangan->id]);
        SettingValidasiStep::create(['jenis_validasi_id' => $jv->id, 'urutan' => 2, 'nama' => 'Persetujuan Wakil Rektor II', 'role_id' => $roleWr2->id]);

        $staffUser = User::create(['name' => 'Staff A', 'username' => 'staffa', 'email' => 'staffa@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $keuanganUser = User::create(['name' => 'Kabid Keuangan', 'username' => 'keuangan', 'email' => 'keu@uis.ac.id', 'roles' => 'keuangan_bauk', 'password' => 'password']);
        $wr2User = User::create(['name' => 'Wakil Rektor II', 'username' => 'wr2', 'email' => 'wr2@uis.ac.id', 'roles' => 'pimpinan_universitas', 'password' => 'password']);

        UserRole::create(['user_id' => $staffUser->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $keuanganUser->id, 'role_id' => $roleKeuangan->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $wr2User->id, 'role_id' => $roleWr2->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);

        $pegawaiA = Pegawai::create(['user_id' => $staffUser->id, 'unit_kerja_id' => $unitA->id, 'nip' => '111001', 'nama' => 'Staff A']);
        $periode = PeriodePayroll::create([
            'kode' => '2026-12',
            'nama' => 'Desember 2026',
            'bulan' => 12,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'final',
        ]);
        PayrollItem::create([
            'periode_payroll_id' => $periode->id,
            'pegawai_id' => $pegawaiA->id,
            'nip' => '111001',
            'nama_pegawai' => 'Staff A',
            'gaji_pokok' => 4000000,
            'tunjangan_struktural' => 1000000,
            'take_home_pay' => 5000000,
        ]);

        $jenis = JenisPinjaman::create(['kode' => 'P-YYS', 'nama' => 'Pinjaman Yayasan', 'maks_tenor_bulan' => 24, 'bunga_persen' => 0, 'is_active' => true]);

        return compact('staffUser', 'keuanganUser', 'wr2User', 'pegawaiA', 'jenis', 'unitA', 'modul', 'roleStaff');
    }

    public function test_two_stage_pinjaman_workflow_keuangan_to_wr2_activates_loan(): void
    {
        Storage::fake('local');
        ['staffUser' => $staffUser, 'keuanganUser' => $keuanganUser, 'wr2User' => $wr2User, 'pegawaiA' => $pegawaiA, 'jenis' => $jenis] = $this->seedTwoStageContext();

        // 1. Staff submits loan via Portal with multi-checkbox source & commitment
        $pdf = UploadedFile::fake()->create('permohonan.pdf', 100, 'application/pdf');
        $this->actingAs($staffUser)
            ->post(route('portal.pinjaman.store'), [
                'jenis_pinjaman_id' => $jenis->id,
                'pokok_pinjaman' => 6000000,
                'tenor_bulan' => 12,
                'potong_gaji' => '1',
                'potong_insentif' => '1',
                'mulai_potong_periode' => '2027-01',
                'komitmen_pembayaran' => 'Saya berkomitmen mulai dipotong gaji dan insentif sejak Januari 2027.',
                'catatan' => 'Biaya pendidikan anak',
                'dokumen' => $pdf,
            ])
            ->assertRedirect(route('portal.pinjaman'));

        $pinj = PinjamanPegawai::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertSame(PinjamanPegawai::STATUS_DIAJUKAN, $pinj->status);
        $this->assertSame(1, $pinj->current_step);
        $this->assertSame(2, $pinj->total_steps);
        $this->assertTrue($pinj->potong_gaji);
        $this->assertTrue($pinj->potong_insentif);
        $this->assertSame(500000, $pinj->cicilan_per_bulan);
        $this->assertSame(100000, $pinj->denda_per_bulan);
        Storage::disk('local')->assertExists($pinj->dokumen_path);

        // Notification check at Tahap 1: Keuangan sees it, WR II does NOT yet
        $notifService = app(HeaderNotificationService::class);
        $this->assertTrue(
            $notifService->forUser($keuanganUser)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap 1/2)'))
        );
        $this->assertFalse(
            $notifService->forUser($wr2User)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman'))
        );

        // 2. WR II CANNOT approve at Tahap 1
        $this->actingAs($wr2User)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui'])->assertSessionHasErrors('selected_ids');

        // 3. Stage 1: Keuangan verifies -> advances to Tahap 2/2 (WR II)
        $this->actingAs($keuanganUser)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui', 'catatan_validasi' => 'Layak secara THP (<= 40%)'])->assertRedirect();
        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_DIAJUKAN, $pinj->status);
        $this->assertSame(2, $pinj->current_step);

        // Notification check: WR II sees Tahap 2/2, Keuangan no longer sees Tahap 1, Staff sees Tahap 1/2 passed
        $this->assertTrue(
            $notifService->forUser($wr2User)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap 2/2)'))
        );
        $this->assertFalse(
            $notifService->forUser($keuanganUser)['items']->contains(fn ($n) => str_contains($n['title'], 'Pengajuan Pinjaman (Tahap'))
        );
        $this->assertTrue(
            $notifService->forUser($staffUser)['items']->contains(fn ($n) => $n['title'] === 'Pinjaman Lolos Tahap 1/2')
        );

        // 4. Stage 2: WR II views report, exports Excel, and approves final -> status becomes AKTIF!
        $this->actingAs($wr2User)->get(route('pengajuan-pinjaman.index'))->assertOk()->assertSee('Staff A');
        $this->actingAs($wr2User)->get(route('pengajuan-pinjaman.export'))->assertOk();
        $this->actingAs($wr2User)->post(route('pengajuan-pinjaman.review', $pinj), ['action' => 'disetujui', 'catatan_validasi' => 'Disetujui cair'])->assertRedirect();

        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_AKTIF, $pinj->status);
        $this->assertSame(2, PengajuanApprovalLog::where('approvable_id', $pinj->id)->count());

        // Notification check: Staff receives approved notification
        $this->assertTrue(
            $notifService->forUser($staffUser)['items']->contains(fn ($n) => $n['title'] === 'Pengajuan Pinjaman Disetujui')
        );
    }

    public function test_salary_40_percent_cap_and_mandatory_source_and_commitment_are_enforced(): void
    {
        ['staffUser' => $staffUser, 'jenis' => $jenis] = $this->seedTwoStageContext();

        // Missing both checkboxes -> rejected
        $this->actingAs($staffUser)
            ->post(route('portal.pinjaman.store'), [
                'jenis_pinjaman_id' => $jenis->id,
                'pokok_pinjaman' => 1000000,
                'tenor_bulan' => 5,
                'mulai_potong_periode' => '2027-01',
                'komitmen_pembayaran' => 'Komitmen potong mulai Januari 2027',
                'catatan' => 'Keperluan mendesak',
            ])
            ->assertSessionHasErrors('potong_gaji');

        // Salary is 5,000,000 -> 40% cap is 2,000,000/month. Requesting 2,500,000/month -> rejected!
        $this->actingAs($staffUser)
            ->post(route('portal.pinjaman.store'), [
                'jenis_pinjaman_id' => $jenis->id,
                'pokok_pinjaman' => 10000000,
                'tenor_bulan' => 4,
                'potong_gaji' => '1',
                'mulai_potong_periode' => '2027-01',
                'komitmen_pembayaran' => 'Komitmen potong gaji 4 bulan mulai Januari 2027',
                'catatan' => 'Keperluan mendesak',
            ])
            ->assertSessionHasErrors('pokok_pinjaman');

        // Incentive-only loan does NOT trigger 40% salary cap -> succeeds
        $this->actingAs($staffUser)
            ->post(route('portal.pinjaman.store'), [
                'jenis_pinjaman_id' => $jenis->id,
                'pokok_pinjaman' => 10000000,
                'tenor_bulan' => 4,
                'potong_insentif' => '1',
                'mulai_potong_periode' => '2027-01',
                'komitmen_pembayaran' => 'Komitmen potong dari insentif panitia mulai Januari 2027',
                'catatan' => 'Keperluan mendesak',
            ])
            ->assertRedirect(route('portal.pinjaman'));
    }

    public function test_automatic_late_fee_committee_incentive_deduction_and_lunas_checklist(): void
    {
        ['keuanganUser' => $keuanganUser, 'pegawaiA' => $pegawaiA, 'jenis' => $jenis] = $this->seedTwoStageContext();

        $pinj = PinjamanPegawai::create([
            'pegawai_id' => $pegawaiA->id,
            'jenis_pinjaman_id' => $jenis->id,
            'tanggal_pinjam' => '2026-01-01',
            'pokok_pinjaman' => 2000000,
            'tenor_bulan' => 4,
            'cicilan_per_bulan' => 500000,
            'sisa_pinjaman' => 2000000,
            'mulai_potong_periode' => '2026-01',
            'potong_gaji' => true,
            'potong_insentif' => true,
            'komitmen_pembayaran' => 'Mulai potong Januari 2026',
            'denda_per_bulan' => 100000,
            'status' => PinjamanPegawai::STATUS_AKTIF,
        ]);

        // Deterministic late fee: 2026-01 -> 2026-02 (1 month) = 0 late months; 2026-04 (3 months) = 2 late months = Rp 200.000
        $this->assertSame(0, $pinj->lateMonthsCount('2026-01'));
        $this->assertSame(0, $pinj->lateMonthsCount('2026-02'));
        $this->assertSame(2, $pinj->lateMonthsCount('2026-04'));
        $this->assertSame(200000, $pinj->runningLateFee('2026-04'));

        // Keuangan records off-payroll committee incentive deduction: > 50% (60%) is rejected
        $this->actingAs($keuanganUser)
            ->post(route('pinjaman-pegawai.potong-insentif', $pinj), [
                'sumber_keterangan' => 'Insentif Panitia Wisuda',
                'tanggal_bayar' => '2026-02-20',
                'nominal_insentif_bruto' => 1000000,
                'persen_potongan' => 60,
            ])
            ->assertSessionHasErrors('persen_potongan');

        // Valid 50% deduction (500,000) succeeds & logs ledger
        $this->actingAs($keuanganUser)
            ->post(route('pinjaman-pegawai.potong-insentif', $pinj), [
                'sumber_keterangan' => 'Insentif Panitia Wisuda',
                'tanggal_bayar' => '2026-02-20',
                'nominal_insentif_bruto' => 1000000,
                'persen_potongan' => 50,
            ])
            ->assertRedirect();

        $pinj->refresh();
        $this->assertSame(1500000, $pinj->sisa_pinjaman);
        $this->assertSame('2026-02', $pinj->terakhir_bayar_periode);
        $this->assertSame(1, PinjamanPembayaran::where('pinjaman_pegawai_id', $pinj->id)->where('sumber', PinjamanPembayaran::SUMBER_INSENTIF)->count());

        // Checklist Pelunasan marks loan as lunas and zeros sisa_pinjaman
        $this->actingAs($keuanganUser)
            ->post(route('pinjaman-pegawai.lunas', $pinj), [
                'catatan' => 'Pelunasan tunai di loket BAUK',
                'bebaskan_denda' => '1',
            ])
            ->assertRedirect();

        $pinj->refresh();
        $this->assertSame(PinjamanPegawai::STATUS_LUNAS, $pinj->status);
        $this->assertSame(0, $pinj->sisa_pinjaman);
        $this->assertNotNull($pinj->lunas_at);
        $this->assertSame($keuanganUser->id, $pinj->lunas_by);
        $this->assertSame(1, PinjamanPembayaran::where('pinjaman_pegawai_id', $pinj->id)->where('sumber', PinjamanPembayaran::SUMBER_PELUNASAN)->count());
    }

    public function test_unlinked_staff_user_is_auto_linked_by_clean_name_and_sees_ajukan_button(): void
    {
        ['modul' => $modul, 'unitA' => $unitA, 'roleStaff' => $roleStaff] = $this->seedTwoStageContext();

        $user = User::create([
            'name' => 'Dr. Muhammad Ropianto., M.Kom',
            'username' => 'ropianto_test',
            'email' => 'ropianto_test@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        UserRole::create(['user_id' => $user->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);

        // Pegawai exists with user_id = NULL
        $pegawai = Pegawai::create([
            'user_id' => null,
            'unit_kerja_id' => $unitA->id,
            'nip' => '998877',
            'nama' => 'Muhammad Ropianto',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'M.Kom',
        ]);

        $this->actingAs($user)
            ->get(route('portal.pinjaman'))
            ->assertOk()
            ->assertSee('Ajukan Pinjaman');

        $this->assertSame($user->id, $pegawai->fresh()->user_id);
    }

    public function test_insentif_panitia_menu_auto_deducts_active_loan_and_appears_in_portal_staff(): void
    {
        ['staffUser' => $staffUser, 'keuanganUser' => $keuanganUser, 'pegawaiA' => $pegawaiA, 'jenis' => $jenis] = $this->seedTwoStageContext();

        $pinj = PinjamanPegawai::create([
            'pegawai_id' => $pegawaiA->id,
            'jenis_pinjaman_id' => $jenis->id,
            'tanggal_pinjam' => '2026-12-01',
            'pokok_pinjaman' => 2000000,
            'tenor_bulan' => 4,
            'cicilan_per_bulan' => 500000,
            'sisa_pinjaman' => 2000000,
            'mulai_potong_periode' => '2026-12',
            'potong_gaji' => false,
            'potong_insentif' => true,
            'komitmen_pembayaran' => 'Potong dari insentif panitia',
            'denda_per_bulan' => 100000,
            'status' => PinjamanPegawai::STATUS_AKTIF,
        ]);

        // Keuangan accesses Insentif Panitia menu & records Rp 1.200.000 incentive with 50% deduction
        $this->actingAs($keuanganUser)
            ->get(route('insentif-panitia.index'))
            ->assertOk()
            ->assertSee('Insentif Panitia');

        $this->actingAs($keuanganUser)
            ->post(route('insentif-panitia.store'), [
                'pegawai_id' => $pegawaiA->id,
                'nama_kegiatan' => 'Panitia Wisuda 2026',
                'jabatan_panitia' => 'Sekretaris',
                'tanggal_cair' => '2026-12-20',
                'nominal_bruto' => 1200000,
                'persen_potongan_pinjaman' => 50,
                'status' => 'dicairkan',
            ])
            ->assertRedirect(route('insentif-panitia.index'));

        $insentif = InsentifPanitia::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertSame(600000, $insentif->potongan_pinjaman);
        $this->assertSame(600000, $insentif->nominal_bersih);
        $this->assertSame($pinj->id, $insentif->pinjaman_pegawai_id);

        $pinj->refresh();
        $this->assertSame(1400000, $pinj->sisa_pinjaman);
        $this->assertSame(1, PinjamanPembayaran::where('pinjaman_pegawai_id', $pinj->id)->where('sumber', PinjamanPembayaran::SUMBER_INSENTIF)->count());

        // Staff sees the incentive in Portal "Insentif Saya" and simulation in "Pinjaman Saya"
        $this->actingAs($staffUser)
            ->get(route('portal.insentif'))
            ->assertOk()
            ->assertSee('Panitia Wisuda 2026')
            ->assertSee('600.000');

        $this->actingAs($staffUser)
            ->get(route('portal.pinjaman'))
            ->assertOk()
            ->assertSee('Simulasi Potongan Insentif Panitia');
    }

    public function test_insentif_panitia_excel_template_download_and_multi_format_import_work(): void
    {
        ['keuanganUser' => $keuanganUser, 'pegawaiA' => $pegawaiA, 'jenis' => $jenis] = $this->seedTwoStageContext();

        $pinj = PinjamanPegawai::create([
            'pegawai_id' => $pegawaiA->id,
            'jenis_pinjaman_id' => $jenis->id,
            'tanggal_pinjam' => '2026-12-01',
            'pokok_pinjaman' => 2000000,
            'tenor_bulan' => 4,
            'cicilan_per_bulan' => 500000,
            'sisa_pinjaman' => 2000000,
            'mulai_potong_periode' => '2026-12',
            'potong_gaji' => false,
            'potong_insentif' => true,
            'komitmen_pembayaran' => 'Potong dari insentif panitia',
            'denda_per_bulan' => 100000,
            'status' => PinjamanPegawai::STATUS_AKTIF,
        ]);

        // 1. Download Excel template (.xlsx via Maatwebsite\Excel)
        $this->actingAs($keuanganUser)
            ->get(route('insentif-panitia.template'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=template-insentif-panitia.xlsx');

        // 2. Import CSV format (auto-deducts 50% of Rp 1.000.000 = Rp 500.000)
        $csvContent = "Nama Pegawai / NUP,Nama Kegiatan / Panitia,Jabatan Panitia,Tanggal Pencairan (YYYY-MM-DD),Nominal Bruto,Potong Pinjaman (%),Status (dicairkan/draft),Catatan\n"
            ."Staff A,Panitia Seminar Nasional,Ketua,2026-12-22,1000000,50,dicairkan,SK 01\n";
        $csvFile = UploadedFile::fake()->createWithContent('insentif.csv', $csvContent);

        $this->actingAs($keuanganUser)
            ->post(route('insentif-panitia.import'), ['file' => $csvFile])
            ->assertRedirect(route('insentif-panitia.index'))
            ->assertSessionHas('success');

        $imported = InsentifPanitia::where('nama_kegiatan', 'Panitia Seminar Nasional')->firstOrFail();
        $this->assertSame(500000, $imported->potongan_pinjaman);
        $this->assertSame(500000, $imported->nominal_bersih);
        $this->assertSame(1500000, $pinj->fresh()->sisa_pinjaman);

        // 3. Import genuine XLSX format generated by PhpSpreadsheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Nama Pegawai / NUP', 'Nama Kegiatan / Panitia', 'Jabatan Panitia', 'Tanggal Pencairan (YYYY-MM-DD)', 'Nominal Bruto', 'Potong Pinjaman (%)', 'Status (dicairkan/draft)', 'Catatan'],
            ['111001', 'Panitia Akreditasi Prodi', 'Sekretaris', '2026-12-23', 800000, 50, 'draft', 'Draft XLSX'],
        ]);
        $tmpPath = tempnam(sys_get_temp_dir(), 'ins_').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmpPath);
        $xlsxFile = new UploadedFile($tmpPath, 'insentif.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($keuanganUser)
            ->post(route('insentif-panitia.import'), ['file' => $xlsxFile])
            ->assertRedirect(route('insentif-panitia.index'))
            ->assertSessionHas('success');

        @unlink($tmpPath);

        $draftItem = InsentifPanitia::where('nama_kegiatan', 'Panitia Akreditasi Prodi')->firstOrFail();
        $this->assertSame(InsentifPanitia::STATUS_DRAFT, $draftItem->status);
        $this->assertSame(800000, $draftItem->nominal_bersih);
    }

    public function test_atasan_unit_cannot_see_other_employees_loans_and_only_sees_own_pinjaman(): void
    {
        ['pegawaiA' => $pegawaiA, 'jenis' => $jenis, 'unitA' => $unitA, 'modul' => $modul] = $this->seedTwoStageContext();

        $pValidasiView = Permission::firstOrCreate(['kode' => 'validasi.view'], ['modul_kode' => 'simpeg', 'menu' => 'Validasi', 'nama' => 'Lihat Validasi', 'aksi' => 'view']);
        $roleAtasan = Role::firstOrCreate(['kode' => 'kepala_lembaga'], ['nama' => 'Kepala Lembaga / Biro', 'scope' => 'unit']);
        $roleAtasan->permissions()->syncWithoutDetaching([$pValidasiView->id]);

        $atasanUser = User::create(['name' => 'Kepala LPTI', 'username' => 'kalpti_iso', 'email' => 'kalpti_iso@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        UserRole::create(['user_id' => $atasanUser->id, 'role_id' => $roleAtasan->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);
        Pegawai::create(['user_id' => $atasanUser->id, 'unit_kerja_id' => $unitA->id, 'nip' => '222001', 'nama' => 'Kepala LPTI']);

        $pinjStaff = PinjamanPegawai::create([
            'pegawai_id' => $pegawaiA->id,
            'jenis_pinjaman_id' => $jenis->id,
            'tanggal_pinjam' => '2026-12-01',
            'pokok_pinjaman' => 2000000,
            'tenor_bulan' => 6,
            'cicilan_per_bulan' => 333334,
            'sisa_pinjaman' => 2000000,
            'mulai_potong_periode' => '2027-01',
            'potong_gaji' => true,
            'komitmen_pembayaran' => 'Potong gaji',
            'status' => PinjamanPegawai::STATUS_DIAJUKAN,
        ]);

        // Atasan accessing /pengajuan-pinjaman is redirected to /portal/pinjaman (own data only)
        $this->actingAs($atasanUser)
            ->get(route('pengajuan-pinjaman.index'))
            ->assertRedirect(route('portal.pinjaman'));

        // Atasan viewing /portal/pinjaman does NOT see Staff A's loan
        $this->actingAs($atasanUser)
            ->get(route('portal.pinjaman'))
            ->assertOk()
            ->assertDontSee('Staff A')
            ->assertDontSee('333.334');

        // Atasan cannot review or export other employees' loans
        $this->actingAs($atasanUser)
            ->post(route('pengajuan-pinjaman.review', $pinjStaff), ['action' => 'disetujui'])
            ->assertForbidden();

        $this->actingAs($atasanUser)
            ->get(route('pengajuan-pinjaman.export'))
            ->assertForbidden();
    }

    public function test_staff_insentif_saya_syncs_even_when_duplicate_unlinked_pegawai_row_exists(): void
    {
        ['modul' => $modul, 'unitA' => $unitA, 'roleStaff' => $roleStaff] = $this->seedTwoStageContext();

        $user = User::create([
            'name' => 'Dr. Muhammad Ropianto., M.Kom',
            'username' => 'ropianto_dup',
            'email' => 'ropianto_dup@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        UserRole::create(['user_id' => $user->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitA->id, 'modul_id' => $modul->id]);

        // Linked pegawai row (e.g. from payroll/SISTER)
        Pegawai::create([
            'user_id' => $user->id,
            'unit_kerja_id' => $unitA->id,
            'nip' => '7771106639',
            'nama' => 'Ropianto, M.Kom.',
        ]);

        // Duplicate unlinked pegawai row (where SuperAdmin previously input Insentif Panitia)
        $dupPegawai = Pegawai::create([
            'user_id' => null,
            'unit_kerja_id' => null,
            'nip' => null,
            'nama' => 'Dr. Muhammad Ropianto, S.Kom., M.Kom',
        ]);

        InsentifPanitia::create([
            'pegawai_id' => $dupPegawai->id,
            'nama_kegiatan' => 'Panitia Wisuda XV',
            'jabatan_panitia' => 'Koordinator LPTI',
            'periode_kode' => '2026-12',
            'tanggal_cair' => '2026-12-17',
            'nominal_bruto' => 3500000,
            'persen_potongan_pinjaman' => 0,
            'potongan_pinjaman' => 0,
            'nominal_bersih' => 3500000,
            'status' => InsentifPanitia::STATUS_DICAIRKAN,
        ]);

        // Staff logs in -> Insentif Saya MUST show Rp 3.500.000 immediately
        $this->actingAs($user)
            ->get(route('portal.insentif'))
            ->assertOk()
            ->assertSee('Panitia Wisuda XV')
            ->assertSee('3.500.000');
    }

    public function test_insentif_year_filter_is_active_visibility_and_datatable_totals(): void
    {
        ['staffUser' => $staffUser, 'keuanganUser' => $keuanganUser, 'pegawaiA' => $pegawaiA] = $this->seedTwoStageContext();

        $th2025 = \App\Models\TahunInsentif::updateOrCreate(['tahun' => 2025], ['is_active' => true]);
        \App\Models\TahunInsentif::updateOrCreate(['tahun' => 2026], ['is_active' => true]);

        InsentifPanitia::create([
            'pegawai_id' => $pegawaiA->id,
            'nama_kegiatan' => 'Panitia Wisuda 2025',
            'periode_kode' => '2025-11',
            'tanggal_cair' => '2025-11-10',
            'nominal_bruto' => 1000000,
            'potongan_pinjaman' => 0,
            'nominal_bersih' => 1000000,
            'status' => InsentifPanitia::STATUS_DICAIRKAN,
        ]);

        InsentifPanitia::create([
            'pegawai_id' => $pegawaiA->id,
            'nama_kegiatan' => 'Panitia Wisuda 2026',
            'periode_kode' => '2026-12',
            'tanggal_cair' => '2026-12-10',
            'nominal_bruto' => 2500000,
            'potongan_pinjaman' => 0,
            'nominal_bersih' => 2500000,
            'status' => InsentifPanitia::STATUS_DICAIRKAN,
        ]);

        // Keuangan sees 2026 by default with TOTAL TAHUN 2026
        $this->actingAs($keuanganUser)
            ->get(route('insentif-panitia.index'))
            ->assertOk()
            ->assertSee('Panitia Wisuda 2026')
            ->assertDontSee('Panitia Wisuda 2025')
            ->assertSee('TOTAL TAHUN 2026');

        // Staff sees 2025 when filtering tahun=2025 while 2025 is active
        $this->actingAs($staffUser)
            ->get(route('portal.insentif', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Panitia Wisuda 2025')
            ->assertSee('TOTAL TAHUN 2025');

        // Keuangan toggles 2025 -> is_active = false
        $this->actingAs($keuanganUser)
            ->patch(route('insentif-panitia.tahun.toggle', $th2025))
            ->assertRedirect();

        $this->assertFalse($th2025->fresh()->is_active);

        // Staff can NO LONGER see 2025 (falls back to active year 2026)
        $this->actingAs($staffUser)
            ->get(route('portal.insentif', ['tahun' => 2025]))
            ->assertOk()
            ->assertDontSee('Panitia Wisuda 2025')
            ->assertSee('Panitia Wisuda 2026')
            ->assertSee('TOTAL TAHUN 2026');

        // Keuangan CAN still audit 2025 via ?tahun=2025
        $this->actingAs($keuanganUser)
            ->get(route('insentif-panitia.index', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Panitia Wisuda 2025')
            ->assertSee('TOTAL TAHUN 2025');
    }
}
