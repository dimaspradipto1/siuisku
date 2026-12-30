<?php

namespace Tests\Feature;

use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PeriodeCuti;
use App\Models\Role;
use App\Models\StatusAktif;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MonitoringSisaCutiTest extends TestCase
{
    use RefreshDatabase;

    private ?string $temporaryWorkbookPath = null;

    private function actingAsAdmin(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);

        $this->actingAs($user);
    }

    public function test_index_is_empty_until_jatah_records_exist_and_marks_usage_as_unavailable(): void
    {
        $this->actingAsAdmin();

        $this->get(route('monitoring-sisa-cuti.index'))
            ->assertOk()
            ->assertSee('Sisa Cuti Pegawai')
            ->assertSee('Cuti Dipakai')
            ->assertSee('monitoring-sisa-cuti-table');

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-sisa-cuti.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_index_returns_filtered_jatah_records_without_fabricating_usage_values(): void
    {
        $this->actingAsAdmin();
        $unitKerja = $this->createUnitKerja();
        $otherUnit = $this->createUnitKerja('U02', 'Fakultas Teknik');
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $pegawai = $this->createPegawai('1000000001', 'Adit Pegawai', $unitKerja->id);
        $otherPegawai = $this->createPegawai('1000000002', 'Budi Pegawai', $otherUnit->id);

        JatahCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 12,
        ]);
        PengajuanCuti::factory()
            ->for($pegawai)
            ->for($periodeCuti)
            ->for($jenisCuti)
            ->create([
                'tanggal_mulai' => '2026-03-02',
                'tanggal_selesai' => '2026-03-05',
                'lama_cuti' => 4,
                'status' => PengajuanCuti::STATUS_DISETUJUI,
            ]);
        JatahCuti::create([
            'pegawai_id' => $otherPegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 8,
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-sisa-cuti.index', [
                'unit_kerja_id' => $unitKerja->id,
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', '1000000001')
            ->assertJsonPath('data.0.nama_pegawai', 'Adit Pegawai')
            ->assertJsonPath('data.0.jumlah_cuti', '12')
            ->assertJsonPath('data.0.cuti_dipakai', '<span class="fw-semibold text-danger">4</span>')
            ->assertJsonPath('data.0.sisa_cuti', '<span class="fw-semibold text-success">8</span>');
    }

    public function test_index_accumulates_all_approved_annual_leaves_in_same_year_across_periods(): void
    {
        $this->actingAsAdmin();
        $unitKerja = $this->createUnitKerja();
        $periodeA = $this->createPeriodeCuti('PC-2026');
        $periodeB = PeriodeCuti::create([
            'kode' => 'CT26',
            'nama' => 'Periode Cuti 2026 (Baru)',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        $jenisCuti = $this->createJenisCuti();
        $pegawai = $this->createPegawai('1014059002', 'Dr. Muhammad Ropianto, S.Kom., M.Kom.', $unitKerja->id);

        JatahCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeB->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 12,
        ]);

        // Cuti 1 (4 hari) tercatat pada periodeA di tahun 2026
        PengajuanCuti::factory()
            ->for($pegawai)
            ->for($periodeA)
            ->for($jenisCuti)
            ->create([
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-23',
                'lama_cuti' => 4,
                'status' => PengajuanCuti::STATUS_DISETUJUI,
            ]);

        // Cuti 2 (1 hari) tercatat pada periodeB di tahun 2026
        PengajuanCuti::factory()
            ->for($pegawai)
            ->for($periodeB)
            ->for($jenisCuti)
            ->create([
                'tanggal_mulai' => '2026-12-31',
                'tanggal_selesai' => '2026-12-31',
                'lama_cuti' => 1,
                'status' => PengajuanCuti::STATUS_DISETUJUI,
            ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-sisa-cuti.index', [
                'periode_cuti_id' => $periodeB->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.jumlah_cuti', '12')
            ->assertJsonPath('data.0.cuti_dipakai', '<span class="fw-semibold text-danger">5</span>')
            ->assertJsonPath('data.0.sisa_cuti', '<span class="fw-semibold text-success">7</span>');
    }

    public function test_index_auto_generates_annual_jatah_for_active_employees_without_manual_button(): void
    {
        $this->actingAsAdmin();
        $unitKerja = $this->createUnitKerja();
        $this->createJenisCuti();
        $activeStatus = StatusAktif::create([
            'kode' => 'AA',
            'nama' => 'Aktif',
            'status_keluar' => false,
        ]);
        $exitStatus = StatusAktif::create([
            'kode' => 'K',
            'nama' => 'Keluar',
            'status_keluar' => true,
        ]);
        $pegawaiAktif1 = $this->createPegawai('1000000011', 'Pegawai Aktif Satu', $unitKerja->id, $activeStatus->id);
        $pegawaiAktif2 = $this->createPegawai('1000000012', 'Pegawai Aktif Dua', $unitKerja->id, $activeStatus->id);
        $pegawaiKeluar = $this->createPegawai('1000000013', 'Pegawai Keluar', $unitKerja->id, $exitStatus->id);

        $this->get(route('monitoring-sisa-cuti.index'))
            ->assertOk()
            ->assertDontSee('Generate Jatah Cuti Tahunan');

        $this->assertDatabaseHas('jatah_cutis', [
            'pegawai_id' => $pegawaiAktif1->id,
            'jumlah_cuti' => 12,
        ]);
        $this->assertDatabaseHas('jatah_cutis', [
            'pegawai_id' => $pegawaiAktif2->id,
            'jumlah_cuti' => 12,
        ]);
        $this->assertDatabaseMissing('jatah_cutis', [
            'pegawai_id' => $pegawaiKeluar->id,
        ]);
    }

    public function test_import_upserts_rows_from_the_workbook(): void
    {
        $this->actingAsAdmin();
        $jenisCuti = $this->createJenisCuti();
        $periodeCuti = $this->createPeriodeCuti();
        $pegawai = $this->createPegawai('1000000001', 'Adit Pegawai');
        $file = $this->createWorkbook([
            ['CT26', '1000000001', 12.5],
        ]);

        $this->post(route('monitoring-sisa-cuti.import'), [
            'file' => $file,
            'jenis_cuti_id' => $jenisCuti->id,
            'periode_cuti_id' => $periodeCuti->id,
        ])
            ->assertRedirect(route('monitoring-sisa-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
            ]))
            ->assertSessionHas('success', 'Impor selesai: 1 data jatah cuti disimpan atau diperbarui.');

        $jatahCuti = JatahCuti::query()->sole();
        $this->assertSame('12.50', $jatahCuti->jumlah_cuti);
        $this->assertSame($pegawai->id, $jatahCuti->pegawai_id);

        $file = $this->createWorkbook([
            ['CT26', '1000000001', 8],
        ]);

        $this->post(route('monitoring-sisa-cuti.import'), [
            'file' => $file,
            'jenis_cuti_id' => $jenisCuti->id,
            'periode_cuti_id' => $periodeCuti->id,
        ])
            ->assertRedirect();

        $this->assertDatabaseCount('jatah_cutis', 1);
        $this->assertSame('8.00', $jatahCuti->refresh()->jumlah_cuti);
    }

    public function test_import_rejects_unknown_period_and_employee_without_writing_any_rows(): void
    {
        $this->actingAsAdmin();
        $jenisCuti = $this->createJenisCuti();
        $file = $this->createWorkbook([
            ['CT99', '9999999999', 12],
        ]);

        $this->from(route('monitoring-sisa-cuti.index'))
            ->post(route('monitoring-sisa-cuti.import'), [
                'file' => $file,
                'jenis_cuti_id' => $jenisCuti->id,
            ])
            ->assertRedirect(route('monitoring-sisa-cuti.index'))
            ->assertSessionHasErrors([
                'file' => 'Impor dibatalkan karena ada data yang tidak valid. Baris 2: kode periode CT99 tidak ditemukan. Baris 2: NUP 9999999999 tidak ditemukan.',
            ]);

        $this->assertDatabaseCount('jatah_cutis', 0);
    }

    public function test_generate_adds_only_missing_annual_jatah_and_keeps_existing_amounts(): void
    {
        $this->actingAsAdmin();
        $unitKerja = $this->createUnitKerja();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $activeStatus = StatusAktif::create([
            'kode' => 'AA',
            'nama' => 'Aktif',
            'status_keluar' => false,
        ]);
        $exitStatus = StatusAktif::create([
            'kode' => 'K',
            'nama' => 'Keluar',
            'status_keluar' => true,
        ]);
        $existingPegawai = $this->createPegawai('1000000001', 'Adit Pegawai', $unitKerja->id, $activeStatus->id);
        $newPegawai = $this->createPegawai('1000000002', 'Budi Pegawai', $unitKerja->id, $activeStatus->id);
        $exitPegawai = $this->createPegawai('1000000003', 'Citra Pegawai', $unitKerja->id, $exitStatus->id);

        $existingJatah = JatahCuti::create([
            'pegawai_id' => $existingPegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 7,
        ]);

        $payload = [
            'periode_cuti_id' => $periodeCuti->id,
            'unit_kerja_id' => $unitKerja->id,
        ];
        $this->post(route('monitoring-sisa-cuti.generate'), $payload)
            ->assertRedirect(route('monitoring-sisa-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'unit_kerja_id' => $unitKerja->id,
                'jenis_cuti_id' => $jenisCuti->id,
            ]))
            ->assertSessionHas('success', 'Jatah cuti tahunan dibuat untuk 1 pegawai. Data jatah yang sudah ada tidak diubah.');

        $this->assertDatabaseCount('jatah_cutis', 2);
        $this->assertSame('7.00', $existingJatah->refresh()->jumlah_cuti);
        $this->assertDatabaseHas('jatah_cutis', [
            'pegawai_id' => $newPegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 12,
        ]);
        $this->assertDatabaseMissing('jatah_cutis', ['pegawai_id' => $exitPegawai->id]);

        $this->post(route('monitoring-sisa-cuti.generate'), $payload)
            ->assertSessionHas('success', 'Jatah cuti tahunan dibuat untuk 0 pegawai. Data jatah yang sudah ada tidak diubah.');

        $this->assertDatabaseCount('jatah_cutis', 2);
    }

    public function test_update_changes_the_allowance_amount(): void
    {
        $this->actingAsAdmin();
        $jenisCuti = $this->createJenisCuti();
        $periodeCuti = $this->createPeriodeCuti();
        $pegawai = $this->createPegawai('1000000001', 'Adit Pegawai');
        $jatahCuti = JatahCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => 12,
        ]);

        $this->put(route('monitoring-sisa-cuti.update', [
            'jatah_cuti' => $jatahCuti->id,
            'periode_cuti_id' => $periodeCuti->id,
        ]), [
            'jumlah_cuti' => 5.5,
        ])
            ->assertRedirect(route('monitoring-sisa-cuti.index', ['periode_cuti_id' => $periodeCuti->id]))
            ->assertSessionHas('success', 'Jumlah jatah cuti berhasil diperbarui.');

        $this->assertSame('5.50', $jatahCuti->refresh()->jumlah_cuti);
    }

    public function test_template_download_returns_the_supplied_workbook(): void
    {
        $this->actingAsAdmin();

        $this->get(route('monitoring-sisa-cuti.template'))
            ->assertOk()
            ->assertDownload('template_import_cuti_pegawai.xlsx');
    }

    public function test_index_forbids_users_without_cuti_view_permission(): void
    {
        $role = Role::create([
            'kode' => 'monitoring_sisa_cuti_viewer',
            'nama' => 'Monitoring Sisa Cuti Viewer',
            'scope' => 'universitas',
        ]);
        $user = User::create([
            'name' => 'Viewer',
            'username' => 'viewer',
            'email' => 'viewer@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($user)->withSession(['active_role_id' => $role->id])
            ->get(route('monitoring-sisa-cuti.index'))
            ->assertForbidden();
    }

    public function test_index_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('monitoring-sisa-cuti.index'))
            ->assertRedirect(route('login'));
    }

    protected function tearDown(): void
    {
        if ($this->temporaryWorkbookPath !== null && file_exists($this->temporaryWorkbookPath)) {
            unlink($this->temporaryWorkbookPath);
        }

        parent::tearDown();
    }

    private function createUnitKerja(string $kode = 'U01', string $nama = 'Unit Utama'): UnitKerja
    {
        return UnitKerja::create([
            'kode' => $kode,
            'nama' => $nama,
        ]);
    }

    private function createPeriodeCuti(string $kode = 'CT26'): PeriodeCuti
    {
        return PeriodeCuti::create([
            'kode' => $kode,
            'nama' => 'Cuti Tahunan 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
    }

    private function createJenisCuti(): JenisCuti
    {
        return JenisCuti::create([
            'kode' => 'THN',
            'nama' => 'Tahunan',
            'standar_cuti' => 12,
        ]);
    }

    private function createPegawai(
        string $nip,
        string $nama,
        ?int $unitKerjaId = null,
        ?int $statusAktifId = null,
    ): Pegawai {
        return Pegawai::create([
            'nip' => $nip,
            'nama' => $nama,
            'unit_kerja_id' => $unitKerjaId,
            'status_aktif_id' => $statusAktifId,
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: int|float}>  $rows
     */
    private function createWorkbook(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray(['Periode Cuti', 'NIP', 'Jumlah Cuti'], null, 'A1');

        foreach ($rows as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($index + 2));
        }

        $path = tempnam(sys_get_temp_dir(), 'jatah-cuti-');
        $this->temporaryWorkbookPath = $path;
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'jatah-cuti.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            UPLOAD_ERR_OK,
            true,
        );
    }
}
