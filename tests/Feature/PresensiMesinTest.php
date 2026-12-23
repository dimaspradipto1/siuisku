<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PresensiMesin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PresensiMesinTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = [
        'Cloud ID',
        'ID',
        'Nama',
        'Tanggal Absensi',
        'Jam Absensi',
        'Verifikasi',
        'Tipe Absensi',
        'Jabatan',
        'Kantor',
    ];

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

    public function test_index_shows_import_and_export_controls(): void
    {
        $this->actingAsAdmin();

        $this->get(route('presensi-mesin.index'))
            ->assertOk()
            ->assertSee('Impor Log dari Mesin Finger')
            ->assertSee('Ekspor Log Presensi');
    }

    public function test_import_stores_raw_logs_and_skips_duplicate_rows(): void
    {
        $this->actingAsAdmin();
        $row = ['C2657C9453333336', '55', 'Lailatul Qadry', '2026-11-27', '12:57', 'Card', 'Absensi Masuk', 'STAF BKAK', 'UIS_BATAM'];
        $file = $this->makeExcelUpload([$row, $row]);

        try {
            $this->post(route('presensi-mesin.import'), [
                'file' => $file,
                'return_to' => 'input-presensi.index',
            ])
                ->assertRedirect(route('input-presensi.index', ['tanggal' => '2026-11-27']))
                ->assertSessionHas('success', 'Impor selesai: 1 log baru disimpan, 1 duplikat dilewati (0 cocok ke data pegawai).');

            $this->post(route('presensi-mesin.import'), ['file' => $file])
                ->assertRedirect(route('presensi-mesin.index'))
                ->assertSessionHas('success', 'Impor selesai: 0 log baru disimpan, 2 duplikat dilewati (0 cocok ke data pegawai).');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseCount('presensi_mesins', 1);
        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => '55',
            'nama_pegawai' => 'Lailatul Qadry',
            'tanggal_absensi' => '2026-11-27',
            'jam_absensi' => '12:57:00',
            'verifikasi' => 'Card',
            'tipe_absensi' => null,
            'cloud_id' => null,
            'jabatan' => null,
            'kantor' => null,
        ]);
    }

    public function test_invalid_row_cancels_the_entire_import(): void
    {
        $this->actingAsAdmin();
        $validRow = ['C2657C9453333336', '55', 'Lailatul Qadry', '2026-11-27', '12:57', 'Card', 'Absensi Masuk', 'STAF BKAK', 'UIS_BATAM'];
        $invalidRow = ['C2657C9453333336', '56', 'Nama Pegawai', 'tanggal-salah', '08:00', 'Sidik Jari', 'Absensi Masuk', 'STAF', 'UIS_BATAM'];
        $file = $this->makeExcelUpload([$validRow, $invalidRow]);

        try {
            $this->post(route('presensi-mesin.import'), ['file' => $file])
                ->assertRedirect()
                ->assertSessionHasErrors('file');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseCount('presensi_mesins', 0);
    }

    public function test_import_allows_nullable_columns_and_keeps_unmatched_pegawai_logs(): void
    {
        $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1027108604',
            'nama' => 'Pegawai Cocok',
        ]);
        $headers = ['ID', 'Nama', 'Tanggal Absensi', 'Jam Absensi'];
        $rows = [
            [(string) $pegawai->id, 'Pegawai Cocok', '2026-11-27', '08:00'],
            ['999999', 'Pegawai Tidak Cocok', '2026-11-27', '08:15'],
        ];
        $file = $this->makeExcelUpload($rows, $headers);

        try {
            $this->post(route('presensi-mesin.import'), ['file' => $file])
                ->assertRedirect(route('presensi-mesin.index'))
                ->assertSessionHas('success', 'Impor selesai: 2 log baru disimpan, 0 duplikat dilewati (1 cocok ke data pegawai).');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => (string) $pegawai->id,
            'pegawai_id' => $pegawai->id,
            'verifikasi' => null,
            'tipe_absensi' => null,
            'jabatan' => null,
            'kantor' => null,
        ]);
        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => '999999',
            'pegawai_id' => null,
            'nama_pegawai' => 'Pegawai Tidak Cocok',
        ]);
    }

    public function test_import_matches_by_employee_name_and_auto_defaults_attendance_date(): void
    {
        $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '7770824839',
            'nama' => 'Dimas Pradipto, S.Kom., M.Kom',
        ]);

        // Finger machine slot ID is 81 (NOT pegawai.id), and Nama has no academic title
        $rusdi = Pegawai::create([
            'nip' => '7770925880',
            'nama' => 'Rusdiyanto, S.Kom',
        ]);
        $rows = [
            ['C2657C9453333336', '81', 'Dimas Pradipto', '2026-11-27', '08:05', 'Card', 'Absensi Masuk', 'STAF LPTI', 'UIS_BATAM'],
            ['C2657C9453333336', '81', 'Dimas Pradipto', '2026-11-27', '17:02', 'Card', 'Selesai Istirahat', 'STAF LPTI', 'UIS_BATAM'],
            ['C2657C9453333336', '238', 'RUSDIANTO ', '2026-11-26', '14:01', 'Sidik Jari', 'N/A', 'STAF LPTI', 'UIS_BATAM'],
        ];
        $file = $this->makeExcelUpload($rows);

        try {
            $this->post(route('presensi-mesin.import'), ['file' => $file])
                ->assertRedirect(route('presensi-mesin.index'))
                ->assertSessionHas('success', 'Impor selesai: 3 log baru disimpan, 0 duplikat dilewati (3 cocok ke data pegawai).');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => '81',
            'pegawai_id' => $pegawai->id,
            'tanggal_absensi' => '2026-11-27',
        ]);
        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => '238',
            'pegawai_id' => $rusdi->id,
            'tanggal_absensi' => '2026-11-26',
        ]);

        // When no ?tanggal is passed and today has 0 records, default date auto-resolves to 2026-11-27
        $this->assertSame('2026-11-27', \App\Services\PresensiMesinImportService::resolveDefaultTanggal(null));
    }

    public function test_staff_sees_finger_logs_in_portal_kehadiran_and_unit_leader_only_sees_own_unit(): void
    {
        $modul = \App\Models\Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true]);
        $pKehadiranView = \App\Models\Permission::firstOrCreate(['kode' => 'kehadiran.view'], ['modul_kode' => 'simpeg', 'menu' => 'Kehadiran', 'nama' => 'Lihat Kehadiran', 'aksi' => 'view']);
        $roleKepala = \App\Models\Role::firstOrCreate(['kode' => 'kepala_lembaga'], ['nama' => 'Kepala Lembaga / Biro', 'scope' => 'unit']);
        $roleKepala->permissions()->syncWithoutDetaching([$pKehadiranView->id]);
        $roleStaff = \App\Models\Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);

        $unitLpti = \App\Models\UnitKerja::create(['kode' => 'LPTI-K', 'nama' => 'LPTI']);
        $unitBauk = \App\Models\UnitKerja::create(['kode' => 'BAUK-K', 'nama' => 'BAUK']);

        $kepalaLpti = User::create(['name' => 'Kepala LPTI', 'username' => 'kalpti_k', 'email' => 'kalpti_k@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        $staffLpti = User::create(['name' => 'Staff LPTI', 'username' => 'staff_lpti', 'email' => 'staff_lpti@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $staffBauk = User::create(['name' => 'Staff BAUK', 'username' => 'staff_bauk', 'email' => 'staff_bauk@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);

        \App\Models\UserRole::create(['user_id' => $kepalaLpti->id, 'role_id' => $roleKepala->id, 'unit_kerja_id' => $unitLpti->id, 'modul_id' => $modul->id]);
        \App\Models\UserRole::create(['user_id' => $staffLpti->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitLpti->id, 'modul_id' => $modul->id]);
        \App\Models\UserRole::create(['user_id' => $staffBauk->id, 'role_id' => $roleStaff->id, 'unit_kerja_id' => $unitBauk->id, 'modul_id' => $modul->id]);

        $pegLpti = Pegawai::create(['user_id' => $staffLpti->id, 'unit_kerja_id' => $unitLpti->id, 'nip' => '88801', 'nama' => 'Staff LPTI']);
        $pegBauk = Pegawai::create(['user_id' => $staffBauk->id, 'unit_kerja_id' => $unitBauk->id, 'nip' => '88802', 'nama' => 'Staff BAUK']);

        PresensiMesin::create([
            'finger_id' => '81',
            'pegawai_id' => $pegLpti->id,
            'nama_pegawai' => 'Staff LPTI',
            'tanggal_absensi' => '2026-11-27',
            'jam_absensi' => '08:15:00',
            'verifikasi' => 'Card',
            'tipe_absensi' => 'Absensi Masuk',
            'kantor' => 'UIS_BATAM',
            'source_hash' => 'hash-lpti-1',
        ]);
        PresensiMesin::create([
            'finger_id' => '82',
            'pegawai_id' => $pegBauk->id,
            'nama_pegawai' => 'Staff BAUK',
            'tanggal_absensi' => '2026-11-27',
            'jam_absensi' => '08:20:00',
            'verifikasi' => 'Card',
            'tipe_absensi' => 'Absensi Masuk',
            'kantor' => 'UIS_BATAM',
            'source_hash' => 'hash-bauk-1',
        ]);

        // 1. Staff LPTI visits /portal/kehadiran (no month param) -> auto-jumps to Nov 2026 & shows 08:15 finger log
        $this->actingAs($staffLpti)
            ->get(route('portal.kehadiran'))
            ->assertOk()
            ->assertSee('27/11/2026')
            ->assertSee('08:15')
            ->assertSee('Mesin Finger');

        // 2. Kepala LPTI visits Monitoring Presensi DataTable AJAX (Dec 2026 period = 25 Nov - 25 Dec) -> sees Staff LPTI ONLY, NOT Staff BAUK
        $this->actingAs($kepalaLpti)
            ->getJson(route('monitoring-presensi.index', ['month' => 12, 'year' => 2026]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Staff LPTI')
            ->assertDontSee('Staff BAUK');
    }

    public function test_export_only_includes_logs_in_the_selected_date_range(): void
    {
        $this->actingAsAdmin();
        $this->createLog('55', '2026-11-27', 'hash-nov-27');
        $this->createLog('56', '2026-11-28', 'hash-nov-28');

        $response = $this->get(route('presensi-mesin.export', [
            'tanggal_mulai' => '2026-11-27',
            'tanggal_selesai' => '2026-11-27',
        ]))->assertOk();

        $contents = $response->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'presensi-export-');

        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();

            $this->assertSame('Cloud ID', $sheet->getCell('A1')->getValue());
            $this->assertSame('55', $sheet->getCell('B2')->getValue());
            $this->assertSame(2, $sheet->getHighestDataRow());

            $workbook->disconnectWorksheets();
        } finally {
            @unlink($path);
        }
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function makeExcelUpload(array $rows, ?array $headers = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'presensi-import-');
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->fromArray([$headers ?? self::HEADERS, ...$rows], null, 'A1');
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        return new UploadedFile($path, 'presensi.xlsx', null, UPLOAD_ERR_OK, true);
    }

    private function createLog(string $fingerId, string $date, string $hash): void
    {
        PresensiMesin::create([
            'cloud_id' => 'C2657C9453333336',
            'finger_id' => $fingerId,
            'nama_pegawai' => 'Nama Pegawai '.$fingerId,
            'tanggal_absensi' => $date,
            'jam_absensi' => '08:00:00',
            'verifikasi' => 'Sidik Jari',
            'tipe_absensi' => 'Absensi Masuk',
            'jabatan' => 'Staf',
            'kantor' => 'UIS_BATAM',
            'source_hash' => hash('sha256', $hash),
        ]);
    }
}
