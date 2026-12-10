<?php

namespace Tests\Feature;

use App\Models\Agama;
use App\Models\HubunganKerja;
use App\Models\KlasifikasiSdm;
use App\Models\Pegawai;
use App\Models\Permission;
use App\Models\RiwayatHomebase;
use App\Models\Role;
use App\Models\StatusAktif;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PegawaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_an_empty_employee_list_without_seeded_employee_records(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('pegawai.index'))
            ->assertOk()
            ->assertViewIs('layouts.pages.pegawai.index')
            ->assertSee('Belum ada data pegawai.')
            ->assertSee('Data Pegawai')
            ->assertSee('Tambah Pegawai')
            ->assertSee('Import Data Pegawai')
            ->assertSee(route('pegawai.import-template'), false)
            ->assertSee('Hapus')
            ->assertSee('Aksi')
            ->assertSee('Cari')
            ->assertSee('-- Semua --')
            ->assertSee('id="pegawai-table"', false)
            ->assertSee('id="pegawaiToolbar"', false)
            ->assertSee('id="pegawaiFilterForm"', false)
            ->assertSee('id="pegawaiBulkDeleteForm"', false)
            ->assertSee('nav-text">Data Pegawai</span>', false)
            ->assertDontSee('href="apps-calendar.html"', false)
            ->assertDontSee('SISTER')
            ->assertSee('id="btnTogglePegawaiFilter"', false)
            ->assertSee('aria-controls="pegawaiFilterCol"', false)
            ->assertSee('data-bs-target="#unitKerjaFilterPanel"', false)
            ->assertSee('class="accordion-collapse collapse show"', false);

        $this->assertDatabaseCount('pegawais', 0);
    }

    public function test_admin_can_download_the_pegawai_import_template(): void
    {
        $admin = $this->createAdmin();
        $this->createReferences();
        $response = $this->actingAs($admin)
            ->get(route('pegawai.import-template'))
            ->assertOk()
            ->assertDownload('template-import-pegawai.xlsx');

        $temporaryFile = tempnam(sys_get_temp_dir(), 'pegawai-template-');
        $this->assertNotFalse($temporaryFile);
        file_put_contents($temporaryFile, $response->streamedContent());

        try {
            $workbook = IOFactory::load($temporaryFile);
            $headers = $workbook->getSheetByName('Format Isian')->rangeToArray('A1:K1', null, true, false)[0];

            $this->assertSame([
                'NIP',
                'NIDN',
                'NUPTK',
                'Nama Pegawai',
                'Unit Kerja',
                'Status',
                'Jenis Kelamin (L/P)',
                'Agama',
                'Tanggal Lahir (YYYY-MM-DD)',
                'Hubungan Kerja',
                'Jabatan Akademik',
            ], $headers);

            $workbook->disconnectWorksheets();
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }

    public function test_admin_can_import_pegawai_using_reference_codes_or_names(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();
        $file = $this->createPegawaiImportFile([
            ['1000000005', 'NIDN-1005', 'NUPTK-1005', 'Pegawai Impor', 'Universitas Ibnu Sina', 'A', 'L', 'Islam', '1990-01-15', 'TY', 'Dosen'],
        ]);

        $this->actingAs($admin)
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success', 'Import berhasil: 1 data pegawai ditambahkan.');

        $this->assertDatabaseHas('pegawais', [
            'nip' => '1000000005',
            'nidn' => 'NIDN-1005',
            'nuptk' => 'NUPTK-1005',
            'nama' => 'Pegawai Impor',
            'jenis_kelamin' => 'L',
            'agama_id' => $references['agama']->id,
            'tanggal_lahir' => '1990-01-15',
            'unit_kerja_id' => $references['unitKerja']->id,
            'status_aktif_id' => $references['statusAktif']->id,
            'hubungan_kerja_id' => $references['hubunganKerja']->id,
            'klasifikasi_sdm_id' => $references['klasifikasiSdm']->id,
        ]);
    }

    public function test_admin_can_import_pegawai_with_full_profile_fields_and_nama_references(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();
        $statusNikah = \App\Models\StatusPernikahan::create(['kode' => 'M', 'nama' => 'Menikah']);
        $bank = \App\Models\Bank::create(['kode' => 'B01', 'nama' => 'BNI']);
        $suku = \App\Models\Suku::create(['nama' => 'Melayu']);
        $golDarah = \App\Models\GolonganDarah::create(['nama' => 'O']);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([[
            'NIP',
            'NIDN',
            'NUPTK',
            'Nama Pegawai',
            'Unit Kerja',
            'Status',
            'Jenis Kelamin (L/P)',
            'Agama',
            'Tanggal Lahir (YYYY-MM-DD)',
            'Hubungan Kerja',
            'Jabatan Akademik',
            'Gelar Depan',
            'Gelar Belakang',
            'Tempat Lahir',
            'Status Pernikahan',
            'Email Perguruan Tinggi',
            'No. HP Utama',
            'No. KTP',
            'NPWP',
            'Bank',
            'No. Rekening',
            'Suku',
            'Golongan Darah',
        ]], null, 'A1');
        $sheet->fromArray([[
            '1000000099',
            'NIDN-1099',
            'NUPTK-1099',
            'Budi Santoso',
            'Universitas Ibnu Sina',
            'Aktif',
            'L',
            'Islam',
            '1988-06-20',
            'Tetap Yayasan',
            'Dosen',
            'Dr.',
            'M.Kom.',
            'Batam',
            'Menikah',
            'budi@uis.ac.id',
            '081234567890',
            '2171012006880001',
            '12.345.678.9-215.000',
            'BNI',
            '0123456789',
            'Melayu',
            'O',
        ]], null, 'A2');

        $file = UploadedFile::fake()->create(
            'pegawai-lengkap.xlsx',
            1,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        try {
            (new Xlsx($spreadsheet))->save($file->getPathname());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        $this->actingAs($admin)
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success', 'Import berhasil: 1 data pegawai ditambahkan.');

        $this->assertDatabaseHas('pegawais', [
            'nip' => '1000000099',
            'nama' => 'Budi Santoso',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'M.Kom.',
            'tempat_lahir' => 'Batam',
            'status_pernikahan_id' => $statusNikah->id,
            'email_perguruan_tinggi' => 'budi@uis.ac.id',
            'no_hp_utama' => '081234567890',
            'no_ktp' => '2171012006880001',
            'npwp' => '12.345.678.9-215.000',
            'bank_id' => $bank->id,
            'no_rekening' => '0123456789',
            'suku_id' => $suku->id,
            'golongan_darah_id' => $golDarah->id,
        ]);
    }

    public function test_admin_can_import_pegawai_with_minimal_nip_nama_and_jenis_kelamin_columns(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([[
            'NUP',
            'Nama Lengkap',
            'L/P',
            'Status',
        ]], null, 'A1');
        $sheet->fromArray([
            ['7770809507', 'Larisang', 'L', 'Aktif'],
            ['7770608455', 'Fitri Sari Dewi', 'P', ''],
        ], null, 'A2');

        $file = UploadedFile::fake()->create(
            'pegawai-minimal.xlsx',
            1,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        try {
            (new Xlsx($spreadsheet))->save($file->getPathname());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        $this->actingAs($admin)
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success', 'Import berhasil: 2 data pegawai ditambahkan.');

        $this->assertDatabaseHas('pegawais', [
            'nip' => '7770809507',
            'nama' => 'Larisang',
            'jenis_kelamin' => 'L',
            'status_aktif_id' => $references['statusAktif']->id,
            'tanggal_lahir' => null,
        ]);

        $this->assertDatabaseHas('pegawais', [
            'nip' => '7770608455',
            'nama' => 'Fitri Sari Dewi',
            'jenis_kelamin' => 'P',
            'status_aktif_id' => null,
        ]);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('data.0.nama_pegawai', 'Fitri Sari Dewi')
            ->assertJsonPath('data.0.jenis_kelamin_label', 'Perempuan')
            ->assertJsonPath('data.1.nama_pegawai', 'Larisang')
            ->assertJsonPath('data.1.jenis_kelamin_label', 'Laki-laki')
            ->assertJsonPath('data.1.status', 'A');
    }

    public function test_admin_can_import_multiple_pegawai_with_empty_nip_and_table_defaults_to_dash(): void
    {
        $admin = $this->createAdmin();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([[
            'NIP',
            'Nama Pegawai',
            'Jenis Kelamin (L/P)',
        ]], null, 'A1');
        $sheet->fromArray([
            ['', 'Pegawai Tanpa NIP 1', 'L'],
            ['-', 'Pegawai Tanpa NIP 2', ''],
        ], null, 'A2');

        $file = UploadedFile::fake()->create(
            'pegawai-tanpa-nip.xlsx',
            1,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        try {
            (new Xlsx($spreadsheet))->save($file->getPathname());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        $this->actingAs($admin)
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success', 'Import berhasil: 2 data pegawai ditambahkan.');

        $this->assertDatabaseHas('pegawais', [
            'nama' => 'Pegawai Tanpa NIP 1',
            'nip' => null,
            'jenis_kelamin' => 'L',
        ]);
        $this->assertDatabaseHas('pegawais', [
            'nama' => 'Pegawai Tanpa NIP 2',
            'nip' => null,
            'jenis_kelamin' => null,
        ]);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('data.0.nip', '-')
            ->assertJsonPath('data.0.nidn', '-')
            ->assertJsonPath('data.0.nuptk', '-')
            ->assertJsonPath('data.0.unit_kerja', '-')
            ->assertJsonPath('data.0.status', '-')
            ->assertJsonPath('data.1.nip', '-')
            ->assertJsonPath('data.1.jenis_kelamin_label', '-');
    }

    public function test_pegawai_import_rejects_duplicate_nips_without_importing_any_rows(): void
    {
        $admin = $this->createAdmin();
        $this->createReferences();
        Pegawai::create([
            'nip' => '1000000001',
            'nidn' => 'NIDN-1',
            'nuptk' => 'NUPTK-1',
            'nama' => 'Pegawai Lama',
        ]);
        $file = $this->createPegawaiImportFile([
            ['1000000001', 'NIDN-2', 'NUPTK-2', 'Pegawai Duplikat', 'UIS', 'A', 'L', 'ISL', '1990-01-15', 'TY', 'DSN'],
            ['1000000002', 'NIDN-3', 'NUPTK-3', 'Pegawai Baru', 'UIS', 'A', 'P', 'ISL', '1992-05-10', 'TY', 'DSN'],
            ['1000000002', 'NIDN-4', 'NUPTK-4', 'Pegawai Duplikat Dalam File', 'UIS', 'A', 'P', 'ISL', '1992-05-10', 'TY', 'DSN'],
        ]);

        $this->actingAs($admin)
            ->from(route('pegawai.index'))
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('pegawais', 1);
        $this->assertDatabaseMissing('pegawais', ['nip' => '1000000002']);
    }

    public function test_pegawai_import_rejects_duplicate_nidn_and_nuptk(): void
    {
        $admin = $this->createAdmin();
        $this->createReferences();
        Pegawai::create([
            'nip' => '1000000001',
            'nidn' => 'NIDN-1',
            'nuptk' => 'NUPTK-1',
            'nama' => 'Pegawai Lama',
        ]);
        $file = $this->createPegawaiImportFile([
            ['1000000002', 'NIDN-1', 'NUPTK-1', 'Pegawai Baru', 'UIS', 'A', 'L', 'ISL', '1990-01-15', 'TY', 'DSN'],
        ]);

        $this->actingAs($admin)
            ->from(route('pegawai.index'))
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('pegawais', 1);
        $this->assertDatabaseMissing('pegawais', ['nip' => '1000000002']);
    }

    public function test_pegawai_import_rejects_ambiguous_reference_names(): void
    {
        $admin = $this->createAdmin();
        $this->createReferences();
        KlasifikasiSdm::create([
            'kode' => 'DSN2',
            'nama' => 'Dosen',
            'jenis_jabatan' => 'Dosen',
        ]);
        $file = $this->createPegawaiImportFile([
            ['1000000001', 'NIDN-1', 'NUPTK-1', 'Pegawai Valid', 'UIS', 'A', 'L', 'ISL', '1990-01-15', 'TY', 'Dosen'],
        ]);

        $this->actingAs($admin)
            ->from(route('pegawai.index'))
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('pegawais', 0);
    }

    public function test_pegawai_import_is_atomic_when_a_reference_code_is_invalid(): void
    {
        $admin = $this->createAdmin();
        $this->createReferences();
        $file = $this->createPegawaiImportFile([
            ['1000000001', 'NIDN-1', 'NUPTK-1', 'Pegawai Valid', 'UIS', 'A', 'L', 'ISL', '1990-01-15', 'TY', 'DSN'],
            ['1000000002', 'NIDN-2', 'NUPTK-2', 'Pegawai Tidak Valid', 'TIDAK-ADA', 'A', 'P', 'ISL', '1992-05-10', 'TY', 'DSN'],
        ]);

        $this->actingAs($admin)
            ->from(route('pegawai.index'))
            ->post(route('pegawai.import'), ['file' => $file])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('pegawais', 0);
    }

    public function test_users_without_pegawai_create_permission_cannot_import_or_download_template(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($staff)
            ->get(route('pegawai.import-template'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('pegawai.import'), [
                'file' => UploadedFile::fake()->create('pegawai.xlsx', 1),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('pegawais', 0);
    }

    public function test_employee_list_displays_the_status_code_legend(): void
    {
        $admin = $this->createAdmin();
        StatusAktif::create(['kode' => 'AA', 'nama' => 'Aktif']);
        StatusAktif::create(['kode' => 'M', 'nama' => 'Meninggal Dunia']);

        $this->actingAs($admin)
            ->get(route('pegawai.index'))
            ->assertOk()
            ->assertSee('Status')
            ->assertSee('- : -- Pilih Status --')
            ->assertSee('AA : Aktif')
            ->assertSee('M : Meninggal Dunia');
    }

    public function test_admin_can_create_and_view_an_employee_profile_with_a_private_file(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $references = $this->createReferences();

        $this->actingAs($admin)
            ->get(route('pegawai.create'))
            ->assertOk()
            ->assertSee('Data Pegawai')
            ->assertSee('Homebase')
            ->assertSee('Alamat Domisili &amp; Kontak', false)
            ->assertSee('name="tanggal_lahir"', false)
            ->assertDontSee('SISTER');

        $response = $this->actingAs($admin)->post(route('pegawai.store'), [
            'nip' => '1000000001',
            'nama' => 'Pegawai Baru',
            'jenis_kelamin' => 'P',
            'agama_id' => $references['agama']->id,
            'tanggal_lahir' => '1990-01-15',
            'unit_kerja_id' => $references['unitKerja']->id,
            'status_aktif_id' => $references['statusAktif']->id,
            'hubungan_kerja_id' => $references['hubunganKerja']->id,
            'klasifikasi_sdm_id' => $references['klasifikasiSdm']->id,
            'file_ktp' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
        ]);

        $pegawai = Pegawai::query()->sole();

        $response
            ->assertRedirect(route('pegawai.show', $pegawai))
            ->assertSessionHas('success', 'Data pegawai berhasil ditambahkan.');

        $this->assertDatabaseHas('pegawais', [
            'id' => $pegawai->id,
            'nip' => '1000000001',
            'nama' => 'Pegawai Baru',
        ]);
        Storage::disk('local')->assertExists($pegawai->file_ktp);

        $this->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertViewIs('layouts.pages.pegawai.show')
            ->assertSee('Pegawai Baru')
            ->assertSee('Kepegawaian')
            ->assertSee(route('pegawai.file', [$pegawai, 'file_ktp']), false)
            ->assertDontSee('SISTER');

        $this->get(route('pegawai.file', [$pegawai, 'file_ktp']))->assertOk();
    }

    public function test_admin_can_upload_and_replace_employee_photo_directly_from_detail_page(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000010',
            'nama' => 'Pegawai Foto',
        ]);

        $this->actingAs($admin)
            ->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee(route('pegawai.photo.update', $pegawai), false)
            ->assertSee('id="pegawaiPhotoInput"', false);

        $firstPhoto = UploadedFile::fake()->image('foto1.jpg', 200, 240);
        $this->actingAs($admin)
            ->post(route('pegawai.photo.update', $pegawai), ['foto' => $firstPhoto])
            ->assertRedirect(route('pegawai.show', $pegawai))
            ->assertSessionHas('success', 'Foto pegawai berhasil diperbarui.');

        $pegawai->refresh();
        $firstPath = $pegawai->foto_path;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);
        $this->actingAs($admin)->get(route('pegawai.photo', $pegawai))->assertOk();

        $secondPhoto = UploadedFile::fake()->image('foto2.png', 200, 240);
        $this->actingAs($admin)
            ->post(route('pegawai.photo.update', $pegawai), ['foto' => $secondPhoto])
            ->assertRedirect(route('pegawai.show', $pegawai));

        $pegawai->refresh();
        $this->assertNotSame($firstPath, $pegawai->foto_path);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($pegawai->foto_path);
    }

    public function test_employee_list_uses_the_latest_approved_homebase_and_ignores_pending_history(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();
        $homebase = UnitKerja::create([
            'kode' => 'FST',
            'nama' => 'Fakultas Sains dan Teknologi',
            'jenis' => 'fakultas',
            'parent_id' => $references['unitKerja']->id,
            'urutan' => 2,
        ]);
        $pendingHomebase = UnitKerja::create([
            'kode' => 'FEB',
            'nama' => 'Fakultas Ekonomi dan Bisnis',
            'jenis' => 'fakultas',
            'parent_id' => $references['unitKerja']->id,
            'urutan' => 3,
        ]);
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Homebase',
        ]);
        $pegawaiLain = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);

        RiwayatHomebase::create([
            'pegawai_id' => $pegawai->id,
            'homebase_unit_id' => $references['unitKerja']->id,
            'tmt_tugas' => '2024-01-01',
            'status' => RiwayatHomebase::STATUS_DISETUJUI,
        ]);
        RiwayatHomebase::create([
            'pegawai_id' => $pegawai->id,
            'homebase_unit_id' => $homebase->id,
            'tmt_tugas' => '2025-01-01',
            'status' => RiwayatHomebase::STATUS_DISETUJUI,
        ]);
        RiwayatHomebase::create([
            'pegawai_id' => $pegawai->id,
            'homebase_unit_id' => $pendingHomebase->id,
            'tmt_tugas' => '2026-01-01',
            'status' => RiwayatHomebase::STATUS_DIAJUKAN,
        ]);
        RiwayatHomebase::create([
            'pegawai_id' => $pegawaiLain->id,
            'homebase_unit_id' => $references['unitKerja']->id,
            'tmt_tugas' => '2025-01-01',
            'status' => RiwayatHomebase::STATUS_DISETUJUI,
        ]);

        $this->assertSame($homebase->id, $pegawai->currentHomebase()->sole()->homebase_unit_id);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['homebase_unit_id' => $homebase->id, 'draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.nama_pegawai', 'Pegawai Homebase')
            ->assertJsonMissing(['nama_pegawai' => 'Pegawai Lain']);

        $this->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Fakultas Sains dan Teknologi');
    }

    public function test_employee_list_returns_server_side_pages_for_datatables(): void
    {
        $admin = $this->createAdmin();

        for ($index = 1; $index <= 12; $index++) {
            Pegawai::create([
                'nip' => sprintf('100000%04d', $index),
                'nama' => sprintf('Pegawai %02d', $index),
            ]);
        }

        $firstPage = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['draw' => 1, 'start' => 0, 'length' => 5]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 12)
            ->assertJsonPath('recordsFiltered', 12);

        $this->assertCount(5, $firstPage->json('data'));
        $this->assertSame('Pegawai 01', $firstPage->json('data.0.nama_pegawai'));

        $secondPage = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['draw' => 2, 'start' => 5, 'length' => 5]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 12)
            ->assertJsonPath('recordsFiltered', 12);

        $this->assertCount(5, $secondPage->json('data'));
        $this->assertSame('Pegawai 06', $secondPage->json('data.0.nama_pegawai'));
    }

    public function test_employee_search_filter_does_not_conflict_with_datatables_search_payload(): void
    {
        $admin = $this->createAdmin();
        Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Dicari',
        ]);
        Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', [
                'pegawai_search' => 'Dicari',
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => ['value' => '', 'regex' => 'false'],
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.nama_pegawai', 'Pegawai Dicari');
    }

    public function test_employee_cannot_be_assigned_as_their_own_supervisor(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Awal',
        ]);

        $this->actingAs($admin)
            ->putJson(route('pegawai.update', $pegawai), [
                'nip' => $pegawai->nip,
                'nama' => $pegawai->nama,
                'jenis_kelamin' => 'L',
                'agama_id' => $references['agama']->id,
                'tanggal_lahir' => '1990-01-15',
                'unit_kerja_id' => $references['unitKerja']->id,
                'status_aktif_id' => $references['statusAktif']->id,
                'hubungan_kerja_id' => $references['hubunganKerja']->id,
                'klasifikasi_sdm_id' => $references['klasifikasiSdm']->id,
                'atasan_pegawai_id' => $pegawai->id,
            ])
            ->assertUnprocessable()
            ->assertInvalid([
                'atasan_pegawai_id' => 'Atasan pegawai tidak boleh memilih dirinya sendiri.',
            ]);

        $this->assertDatabaseHas('pegawais', [
            'id' => $pegawai->id,
            'nama' => 'Pegawai Awal',
            'atasan_pegawai_id' => null,
        ]);
    }

    public function test_employee_document_upload_rejects_non_document_files(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $references = $this->createReferences();

        $this->actingAs($admin)
            ->post(route('pegawai.store'), [
                'nip' => '1000000001',
                'nama' => 'Pegawai Baru',
                'jenis_kelamin' => 'P',
                'agama_id' => $references['agama']->id,
                'tanggal_lahir' => '1990-01-15',
                'unit_kerja_id' => $references['unitKerja']->id,
                'status_aktif_id' => $references['statusAktif']->id,
                'hubungan_kerja_id' => $references['hubunganKerja']->id,
                'klasifikasi_sdm_id' => $references['klasifikasiSdm']->id,
                'file_ktp' => UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream'),
            ])
            ->assertInvalid([
                'file_ktp' => 'Lampiran harus berupa PDF, JPG, atau JPEG.',
            ]);

        $this->assertDatabaseCount('pegawais', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('pegawai'));
    }

    public function test_users_without_employee_view_permission_cannot_open_the_employee_list(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($staff)
            ->get(route('pegawai.index'))
            ->assertForbidden();
    }

    public function test_admin_can_bulk_delete_employees_and_their_private_files(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $firstPegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Pertama',
            'file_ktp' => 'pegawai/pertama/ktp.pdf',
        ]);
        $secondPegawai = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Kedua',
            'file_ktp' => 'pegawai/kedua/ktp.pdf',
        ]);
        Storage::disk('local')->put($firstPegawai->file_ktp, 'first document');
        Storage::disk('local')->put($secondPegawai->file_ktp, 'second document');

        $this->actingAs($admin)
            ->get(route('pegawai.index'))
            ->assertOk()
            ->assertSee('id="pegawaiBulkSelection"', false)
            ->assertSee('id="selectAllPegawai"', false);

        $dataTableResponse = $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pegawai.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);

        $this->assertStringContainsString('pegawai-row-select', $dataTableResponse->json('data.0.select'));

        $this->delete(route('pegawai.bulk-destroy'), [
            'pegawai_ids' => [$firstPegawai->id, $secondPegawai->id],
        ])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('success', '2 data pegawai yang dipilih berhasil dihapus.');

        $this->assertDatabaseMissing('pegawais', ['id' => $firstPegawai->id]);
        $this->assertDatabaseMissing('pegawais', ['id' => $secondPegawai->id]);
        Storage::disk('local')->assertMissing('pegawai/pertama/ktp.pdf');
        Storage::disk('local')->assertMissing('pegawai/kedua/ktp.pdf');
    }

    public function test_bulk_delete_keeps_all_employees_when_any_selected_employee_has_dependent_records(): void
    {
        $admin = $this->createAdmin();
        $references = $this->createReferences();
        $availablePegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Tanpa Riwayat',
        ]);
        $pegawaiWithHistory = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Dengan Riwayat',
        ]);
        RiwayatHomebase::create([
            'pegawai_id' => $pegawaiWithHistory->id,
            'homebase_unit_id' => $references['unitKerja']->id,
            'tmt_tugas' => '2025-01-01',
            'status' => RiwayatHomebase::STATUS_DISETUJUI,
        ]);

        $this->actingAs($admin)
            ->from(route('pegawai.index'))
            ->delete(route('pegawai.bulk-destroy'), [
                'pegawai_ids' => [$availablePegawai->id, $pegawaiWithHistory->id],
            ])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHas('error', 'Tidak ada data yang dihapus. Salah satu pegawai masih memiliki data terkait.');

        $this->assertModelExists($availablePegawai);
        $this->assertModelExists($pegawaiWithHistory);
    }

    public function test_bulk_delete_rejects_empty_duplicate_and_unknown_employee_selections(): void
    {
        $admin = $this->createAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Terpilih',
        ]);
        $this->actingAs($admin);

        $this->from(route('pegawai.index'))
            ->delete(route('pegawai.bulk-destroy'), ['pegawai_ids' => []])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors([
                'pegawai_ids' => 'Pilih minimal satu data pegawai untuk dihapus.',
            ]);

        $this->from(route('pegawai.index'))
            ->delete(route('pegawai.bulk-destroy'), ['pegawai_ids' => [$pegawai->id, $pegawai->id]])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors('pegawai_ids.1');

        $this->from(route('pegawai.index'))
            ->delete(route('pegawai.bulk-destroy'), ['pegawai_ids' => [999999]])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors([
                'pegawai_ids.0' => 'Salah satu data pegawai yang dipilih tidak ditemukan.',
            ]);

        $this->from(route('pegawai.index'))
            ->delete(route('pegawai.bulk-destroy'), [
                'pegawai_ids' => array_fill(0, 101, $pegawai->id),
            ])
            ->assertRedirect(route('pegawai.index'))
            ->assertSessionHasErrors([
                'pegawai_ids' => 'Maksimal 100 data pegawai dapat dihapus sekaligus.',
            ]);

        $this->assertModelExists($pegawai);
    }

    public function test_employee_view_only_user_cannot_bulk_delete_employees(): void
    {
        $role = Role::create([
            'kode' => 'pegawai_viewer',
            'nama' => 'Pegawai Viewer',
            'scope' => 'universitas',
        ]);
        $permission = Permission::create([
            'modul_kode' => 'simpeg',
            'menu' => 'Pegawai',
            'kode' => 'pegawai.view',
            'nama' => 'Lihat Pegawai',
            'aksi' => 'view',
        ]);
        $role->permissions()->attach($permission);
        $viewer = User::create([
            'name' => 'Viewer',
            'username' => 'viewer',
            'email' => 'viewer@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Tidak Dihapus',
        ]);

        $this->actingAs($viewer)->withSession(['active_role_id' => $role->id])
            ->get(route('pegawai.index'))
            ->assertOk()
            ->assertDontSee('id="pegawaiBulkDeleteForm"', false)
            ->assertDontSee('id="selectAllPegawai"', false);

        $this->actingAs($viewer)->withSession(['active_role_id' => $role->id])
            ->delete(route('pegawai.bulk-destroy'), ['pegawai_ids' => [$pegawai->id]])
            ->assertForbidden();

        $this->assertModelExists($pegawai);
    }

    public function test_guests_cannot_download_private_employee_files(): void
    {
        Storage::fake('local');
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai',
            'file_ktp' => 'pegawai/ktp.pdf',
        ]);
        Storage::disk('local')->put($pegawai->file_ktp, 'private document');

        $this->get(route('pegawai.file', [$pegawai, 'file_ktp']))
            ->assertRedirect(route('login'));
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
    }

    /**
     * @return array{
     *     agama: Agama,
     *     unitKerja: UnitKerja,
     *     statusAktif: StatusAktif,
     *     hubunganKerja: HubunganKerja,
     *     klasifikasiSdm: KlasifikasiSdm
     * }
     */
    private function createReferences(): array
    {
        return [
            'agama' => Agama::create(['kode' => 'ISL', 'nama' => 'Islam']),
            'unitKerja' => UnitKerja::create([
                'kode' => 'UIS',
                'nama' => 'Universitas Ibnu Sina',
                'jenis' => 'universitas',
                'urutan' => 1,
            ]),
            'statusAktif' => StatusAktif::create(['kode' => 'A', 'nama' => 'Aktif']),
            'hubunganKerja' => HubunganKerja::create(['kode' => 'TY', 'nama' => 'Tetap Yayasan']),
            'klasifikasiSdm' => KlasifikasiSdm::create([
                'kode' => 'DSN',
                'nama' => 'Dosen',
                'jenis_jabatan' => 'Dosen',
            ]),
        ];
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function createPegawaiImportFile(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([[
            'NIP',
            'NIDN',
            'NUPTK',
            'Nama Pegawai',
            'Unit Kerja',
            'Status',
            'Jenis Kelamin (L/P)',
            'Agama',
            'Tanggal Lahir (YYYY-MM-DD)',
            'Hubungan Kerja',
            'Jabatan Akademik',
        ]], null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $file = UploadedFile::fake()->create(
            'pegawai.xlsx',
            1,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        try {
            (new Xlsx($spreadsheet))->save($file->getPathname());
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $file;
    }
}
