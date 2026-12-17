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
            'tipe_absensi' => 'Absensi Masuk',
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
        $rows = [
            ['C2657C9453333336', '81', 'Dimas Pradipto', '2026-11-27', '08:05', 'Card', 'Absensi Masuk', 'STAF LPTI', 'UIS_BATAM'],
            ['C2657C9453333336', '81', 'Dimas Pradipto', '2026-11-27', '17:02', 'Card', 'Selesai Istirahat', 'STAF LPTI', 'UIS_BATAM'],
        ];
        $file = $this->makeExcelUpload($rows);

        try {
            $this->post(route('presensi-mesin.import'), ['file' => $file])
                ->assertRedirect(route('presensi-mesin.index'))
                ->assertSessionHas('success', 'Impor selesai: 2 log baru disimpan, 0 duplikat dilewati (2 cocok ke data pegawai).');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertDatabaseHas('presensi_mesins', [
            'finger_id' => '81',
            'pegawai_id' => $pegawai->id,
            'tanggal_absensi' => '2026-11-27',
        ]);

        // When no ?tanggal is passed and today has 0 records, default date auto-resolves to 2026-11-27
        $this->assertSame('2026-11-27', \App\Services\PresensiMesinImportService::resolveDefaultTanggal(null));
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
