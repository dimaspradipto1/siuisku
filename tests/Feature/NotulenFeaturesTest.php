<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PeriodePayroll;
use App\Models\PotonganPegawai;
use App\Models\SertifikasiStaff;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotulenFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_potongan_kegiatan_and_sumbangan_integrate_into_payroll_slip_and_portal(): void
    {
        $this->seed(PayrollMasterSeeder::class);

        $admin = User::create([
            'name' => 'Admin Keuangan',
            'username' => 'keu_notulen',
            'email' => 'keu.notulen@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
        $staff = User::create([
            'name' => 'Staff Notulen',
            'username' => 'staff_notulen',
            'email' => 'staff.notulen@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '20267701',
            'nama' => 'Staff Notulen',
            'email_perguruan_tinggi' => 'staff.notulen@uis.ac.id',
        ]);

        $this->actingAs($admin)->post(route('payroll-profile.sync'))->assertRedirect();

        $periode = PeriodePayroll::firstOrCreate(
            ['kode' => '2026-12'],
            [
                'nama' => 'Desember 2026',
                'bulan' => 12,
                'tahun' => 2026,
                'tanggal_mulai' => '2026-11-25',
                'tanggal_selesai' => '2026-12-25',
                'status' => 'draft',
            ]
        );
        $this->actingAs($admin)->post(route('proses-payroll.generate', $periode))->assertRedirect();

        // Tambah Potongan Kegiatan & Sumbangan Staff
        $this->actingAs($admin)
            ->post(route('potongan-pegawai.store'), [
                'pegawai_id' => $pegawai->id,
                'kategori' => PotonganPegawai::KATEGORI_KEGIATAN,
                'nama_potongan' => 'Kegiatan Milad UIS',
                'nominal' => 75000,
                'bersifat_rutin' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('potongan-pegawai.index'));

        $this->actingAs($admin)
            ->post(route('potongan-pegawai.store'), [
                'pegawai_id' => $pegawai->id,
                'kategori' => PotonganPegawai::KATEGORI_SUMBANGAN,
                'nama_potongan' => 'Sumbangan Sosial',
                'nominal' => 50000,
                'bersifat_rutin' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('potongan-pegawai.index'));

        // Slip gaji pada periode terbuka otomatis memuat Potongan Kegiatan & Sumbangan
        $item = PayrollItem::where('periode_payroll_id', $periode->id)
            ->where('pegawai_id', $pegawai->id)
            ->sole();
        $this->assertSame(75000, (int) $item->potongan_kegiatan);
        $this->assertSame(50000, (int) $item->potongan_sumbangan);

        // Tampil di Slip Gaji
        $this->actingAs($admin)
            ->get(route('proses-payroll.slip', $item))
            ->assertOk()
            ->assertSee('Potongan Kegiatan')
            ->assertSee('75.000,00')
            ->assertSee('Sumbangan')
            ->assertSee('50.000,00');

        // Tampil di Portal Staff (Hubungan Kerja & Potongan)
        $this->actingAs($staff)
            ->get(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'hubungan-kerja']))
            ->assertOk()
            ->assertSee('Kegiatan Milad UIS')
            ->assertSee('Sumbangan Sosial');
    }

    public function test_staff_can_upload_and_delete_bnsp_and_lokal_sertifikasi(): void
    {
        Storage::fake('local');

        $staff = User::create([
            'name' => 'Staff Sertifikasi',
            'username' => 'staff_sertif',
            'email' => 'staff.sertif@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $otherStaff = User::create([
            'name' => 'Staff Lain',
            'username' => 'staff_lain_sertif',
            'email' => 'staff.lain.sertif@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '20267702',
            'nama' => 'Staff Sertifikasi',
        ]);
        Pegawai::create([
            'user_id' => $otherStaff->id,
            'nip' => '20267703',
            'nama' => 'Staff Lain',
        ]);

        // Upload BNSP
        $pdfBnsp = UploadedFile::fake()->create('sertifikat_bnsp.pdf', 120, 'application/pdf');
        $this->actingAs($staff)
            ->post(route('portal.sertifikasi.store'), [
                'kategori' => SertifikasiStaff::KATEGORI_BNSP,
                'nama_sertifikasi' => 'Junior Web Developer',
                'lembaga_penerbit' => 'BNSP',
                'nomor_sertifikat' => 'BNSP-2026-001',
                'tanggal_terbit' => '2026-01-15',
                'file' => $pdfBnsp,
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'klasifikasi']));

        // Upload Lokal
        $pdfLokal = UploadedFile::fake()->create('sertifikat_lokal.pdf', 100, 'application/pdf');
        $this->actingAs($staff)
            ->post(route('portal.sertifikasi.store'), [
                'kategori' => SertifikasiStaff::KATEGORI_LOKAL,
                'nama_sertifikasi' => 'Pelatihan Administrasi Kampus',
                'lembaga_penerbit' => 'UIS Batam',
                'file' => $pdfLokal,
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'klasifikasi']));

        $bnsp = SertifikasiStaff::where('pegawai_id', $pegawai->id)->where('kategori', 'bnsp')->sole();
        $lokal = SertifikasiStaff::where('pegawai_id', $pegawai->id)->where('kategori', 'lokal')->sole();
        Storage::disk('local')->assertExists($bnsp->file_path);

        // View on Klasifikasi Staff page
        $this->actingAs($staff)
            ->get(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'klasifikasi']))
            ->assertOk()
            ->assertSee('Junior Web Developer')
            ->assertSee('Sertifikasi BNSP')
            ->assertSee('Pelatihan Administrasi Kampus')
            ->assertSee('Sertifikasi Lokal');

        // Other staff cannot delete (403)
        $this->actingAs($otherStaff)
            ->delete(route('portal.sertifikasi.destroy', $bnsp))
            ->assertForbidden();

        // Owner deletes -> DB & physical file both deleted
        $storedPath = $bnsp->file_path;
        $this->actingAs($staff)
            ->delete(route('portal.sertifikasi.destroy', $bnsp))
            ->assertRedirect();
        $this->assertDatabaseMissing('sertifikasi_staffs', ['id' => $bnsp->id]);
        Storage::disk('local')->assertMissing($storedPath);
        $this->assertDatabaseHas('sertifikasi_staffs', ['id' => $lokal->id]);
    }

    public function test_setting_kalender_syncs_nasional_and_akademik_to_portal_yearly_and_monthly_calendar(): void
    {
        $admin = User::create([
            'name' => 'Admin Kalender',
            'username' => 'admin_kalender',
            'email' => 'admin.kalender@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
        $staff = User::create([
            'name' => 'Staff Kalender',
            'username' => 'staff_kalender',
            'email' => 'staff.kalender@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '20267709',
            'nama' => 'Staff Kalender',
        ]);

        // Sync Libur Nasional 2026 + Tambah Libur Akademik di Referensi -> Setting Kalender
        $this->actingAs($admin)
            ->post(route('setting-kalender.sync-nasional'), ['tahun' => 2026])
            ->assertRedirect(route('setting-kalender.index', ['tahun' => 2026]));

        $this->actingAs($admin)
            ->post(route('setting-kalender.store'), [
                'kategori' => 'akademik',
                'nama' => 'Libur Semester Ganjil',
                'tanggal_mulai' => '2026-09-28',
                'tanggal_selesai' => '2026-09-30',
            ])
            ->assertRedirect(route('setting-kalender.index', ['tahun' => 2026]));

        // Portal Kehadiran Bulanan (September 2026) menampilkan Libur Akademik & modal static
        $this->actingAs($staff)
            ->get(route('portal.kehadiran', ['bulan' => 9, 'tahun' => 2026, 'view' => 'kalender']))
            ->assertOk()
            ->assertSee('SEPTEMBER')
            ->assertSee('Libur Semester Ganjil')
            ->assertSee('data-bs-backdrop="static"', false);

        // Portal Kehadiran Tahunan (2026) menampilkan 12 bulan & Libur Nasional + Akademik
        $this->actingAs($staff)
            ->get(route('portal.kehadiran', ['tahun' => 2026, 'view' => 'tahunan']))
            ->assertOk()
            ->assertSee('JANUARI')
            ->assertSee('DESEMBER')
            ->assertSee('Hari Kemerdekaan Republik Indonesia')
            ->assertSee('Libur Semester Ganjil');
    }

    public function test_setting_kalender_import_pdf_parser_and_excel_syncs_to_portal(): void
    {
        $admin = User::create([
            'name' => 'Admin Import Kalender',
            'username' => 'admin_import_kalender',
            'email' => 'admin.import.kalender@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
        $staff = User::create([
            'name' => 'Staff Import Kalender',
            'username' => 'staff_import_kalender',
            'email' => 'staff.import.kalender@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '20267710',
            'nama' => 'Staff Import Kalender',
        ]);

        // 1. Unit/Service verification for SK PDF text parser (Gasal + Genap, skipping Page-1 SK header)
        $sampleSkText = <<<'TXT'
KEPUTUSAN REKTOR UNIVERSITAS IBNU SINA
TENTANG PENETAPAN KALENDER AKADEMIK
Memperhatikan : Hasil rapat pimpinan pada hari Selasa, 21 Juli 2026
Lampiran : SK Rektor
KALENDER AKADEMIK 2026-2027
Kegiatan Proses Belajar Mengajar (PBM) Semester Gasal 2026/2027
Family Gathering 01 - 02 Agustus 2026
Wisuda XV UIS 05 Desember 2026
Libur Natal dan Tahun Baru 21 Desember 2026 - 02 Januari 2027
Kegiatan Proses Belajar Mengajar (PBM) Semester Genap 2026/2027
Libur Puasa dan Hari Raya 08 Februari - 13 Maret 2027
TXT;

        $svc = app(\App\Services\KalenderAkademikImportService::class);
        $all = $svc->parseAcademicPdfText($sampleSkText, false);
        $this->assertCount(4, $all);
        $this->assertSame('Family Gathering', $all[0]['nama']);
        $this->assertSame('2026-08-01', $all[0]['tanggal_mulai']);
        $this->assertSame('2026-08-02', $all[0]['tanggal_selesai']);
        $this->assertSame('gasal', $all[0]['semester']);
        $this->assertSame('2026-12-21', $all[2]['tanggal_mulai']);
        $this->assertSame('2027-01-02', $all[2]['tanggal_selesai']);
        $this->assertSame('genap', $all[3]['semester']);

        $onlyHolidays = $svc->parseAcademicPdfText($sampleSkText, true);
        $this->assertCount(2, $onlyHolidays);
        $this->assertSame('Libur Natal dan Tahun Baru', $onlyHolidays[0]['nama']);
        $this->assertSame('Libur Puasa dan Hari Raya', $onlyHolidays[1]['nama']);

        // 2. Download Template Excel
        $this->actingAs($admin)
            ->get(route('setting-kalender.template'))
            ->assertOk();

        // 3. Upload CSV/Excel via Setting Kalender Import -> auto-syncs to Portal Kehadiran
        $csvContent = "Kategori,Nama Agenda / Libur,Tanggal Mulai,Tanggal Selesai,Keterangan\n"
            ."akademik,Libur Natal dan Tahun Baru,2026-12-21,2027-01-02,Semester Gasal 2026/2027\n"
            ."akademik,Libur Puasa dan Hari Raya,2027-02-08,2027-03-13,Semester Genap 2026/2027\n";
        $csvFile = UploadedFile::fake()->createWithContent('kalender-akademik.csv', $csvContent);

        $this->actingAs($admin)
            ->post(route('setting-kalender.import'), ['file' => $csvFile])
            ->assertRedirect(route('setting-kalender.index', ['tahun' => 2026, 'kategori' => 'akademik']));

        $this->assertTrue(\App\Models\HariLibur::query()
            ->where('kategori', 'akademik')
            ->where('nama', 'Libur Natal dan Tahun Baru')
            ->whereDate('tanggal_mulai', '2026-12-21')
            ->whereDate('tanggal_selesai', '2027-01-02')
            ->exists());
        $this->assertTrue(\App\Models\HariLibur::query()
            ->where('kategori', 'akademik')
            ->where('nama', 'Libur Puasa dan Hari Raya')
            ->whereDate('tanggal_mulai', '2027-02-08')
            ->whereDate('tanggal_selesai', '2027-03-13')
            ->exists());

        // Verify synced to Portal Kehadiran (Desember 2026 & Februari 2027)
        $this->actingAs($staff)
            ->get(route('portal.kehadiran', ['bulan' => 12, 'tahun' => 2026, 'view' => 'kalender']))
            ->assertOk()
            ->assertSee('Libur Natal dan Tahun Baru');

        $this->actingAs($staff)
            ->get(route('portal.kehadiran', ['bulan' => 2, 'tahun' => 2027, 'view' => 'kalender']))
            ->assertOk()
            ->assertSee('Libur Puasa dan Hari Raya');
    }

    public function test_staff_can_manage_own_prestasi_in_kompensasi_and_syncs_with_admin(): void
    {
        Storage::fake('public');

        $staff = User::create([
            'name' => 'Staff Prestasi',
            'username' => 'staff_prestasi',
            'email' => 'staff.prestasi@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '20268801',
            'nama' => 'Staff Prestasi',
        ]);

        $otherStaff = User::create([
            'name' => 'Staff Lain Prestasi',
            'username' => 'staff_lain_prestasi',
            'email' => 'staff.lain.prestasi@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        Pegawai::create([
            'user_id' => $otherStaff->id,
            'nip' => '20268802',
            'nama' => 'Staff Lain Prestasi',
        ]);

        $jenis = \App\Models\JenisPenghargaan::create([
            'kode' => 'PRS-01',
            'nama' => 'Prestasi Akademik',
        ]);

        // 1. Staff creates own Prestasi / Penghargaan with file
        $this->actingAs($staff)
            ->post(route('portal.penghargaan.store'), [
                'jenis_penghargaan_id' => $jenis->id,
                'nama_penghargaan' => 'Dosen Teladan 2026',
                'tanggal_penghargaan' => '2026-11-10',
                'no_sk' => 'SK/001/2026',
                'keterangan' => 'Tingkat Universitas',
                'file_penghargaan' => UploadedFile::fake()->create('piagam.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'kompensasi']));

        $item = \App\Models\RiwayatPenghargaan::where('pegawai_id', $pegawai->id)->firstOrFail();
        $this->assertSame('Dosen Teladan 2026', $item->nama_penghargaan);
        Storage::disk('public')->assertExists($item->file_penghargaan);

        // 2. Visible in Portal Kompensasi
        $this->actingAs($staff)
            ->get(route('portal.riwayat', ['section' => 'kompensasi']))
            ->assertOk()
            ->assertSee('Dosen Teladan 2026')
            ->assertSee('Prestasi Akademik');

        // 3. Other staff cannot edit or delete (403)
        $this->actingAs($otherStaff)
            ->put(route('portal.penghargaan.update', $item), [
                'jenis_penghargaan_id' => $jenis->id,
                'nama_penghargaan' => 'Diubah Orang Lain',
                'tanggal_penghargaan' => '2026-11-11',
            ])
            ->assertForbidden();

        $this->actingAs($otherStaff)
            ->delete(route('portal.penghargaan.destroy', $item))
            ->assertForbidden();

        // 4. Owner updates and deletes -> file deleted from public disk
        $this->actingAs($staff)
            ->put(route('portal.penghargaan.update', $item), [
                'jenis_penghargaan_id' => $jenis->id,
                'nama_penghargaan' => 'Dosen Teladan Nasional 2026',
                'tanggal_penghargaan' => '2026-11-12',
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'kompensasi']));

        $this->assertDatabaseHas('riwayat_penghargaans', [
            'id' => $item->id,
            'nama_penghargaan' => 'Dosen Teladan Nasional 2026',
        ]);

        $storedFile = $item->fresh()->file_penghargaan;
        $this->actingAs($staff)
            ->delete(route('portal.penghargaan.destroy', $item))
            ->assertRedirect(route('portal.riwayat', ['section' => 'kompensasi']));

        $this->assertDatabaseMissing('riwayat_penghargaans', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($storedFile);
    }

    public function test_kegiatan_wajib_absent_staff_auto_syncs_potongan_kegiatan_to_payroll_slip(): void
    {
        $this->seed(PayrollMasterSeeder::class);

        $admin = User::create([
            'name' => 'HRD Kegiatan',
            'username' => 'hrd_kegiatan',
            'email' => 'hrd.kegiatan@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
        $staffA = Pegawai::create(['nip' => '20279901', 'nama' => 'Staff Alpha']);
        $staffB = Pegawai::create(['nip' => '20279902', 'nama' => 'Staff Beta']);

        // Cut-off 25-25 verification
        $this->assertSame('2027-01', \App\Models\KegiatanWajib::defaultPeriodeKodeForDate(\Carbon\Carbon::parse('2027-01-06')));
        $this->assertSame('2027-02', \App\Models\KegiatanWajib::defaultPeriodeKodeForDate(\Carbon\Carbon::parse('2027-01-27')));

        // 1. Create open payroll period 2027-01
        $periode = PeriodePayroll::create([
            'kode' => '2027-01',
            'nama' => 'Payroll Januari 2027',
            'tahun' => 2027,
            'bulan' => 1,
            'tanggal_mulai' => '2026-12-26',
            'tanggal_selesai' => '2027-01-25',
            'status' => 'draft',
        ]);

        // 2. HRD creates Kegiatan Wajib with 1-time nominal Rp 50.000
        $this->actingAs($admin)
            ->post(route('kegiatan-wajib.store'), [
                'nama' => 'Pengajian Bulanan Isra Miraj',
                'tanggal' => '2027-01-06',
                'nominal_potongan' => 50000,
                'tempat' => 'Aula Ibnu Sina',
            ])
            ->assertRedirect();

        $kegiatan = \App\Models\KegiatanWajib::where('nama', 'Pengajian Bulanan Isra Miraj')->firstOrFail();
        $this->assertSame('2027-01', $kegiatan->periode_kode);

        // 3. Batch record Staff Alpha & Beta as Tidak Hadir (Kena Potong)
        $this->actingAs($admin)
            ->post(route('kegiatan-wajib.peserta.store', $kegiatan), [
                'pegawai_ids' => [$staffA->id, $staffB->id],
                'status' => \App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN,
                'keterangan' => 'Tidak hadir tanpa konfirmasi',
            ])
            ->assertRedirect(route('kegiatan-wajib.show', $kegiatan));

        $this->assertDatabaseHas('potongan_pegawais', [
            'pegawai_id' => $staffA->id,
            'kategori' => PotonganPegawai::KATEGORI_KEGIATAN,
            'periode_kode' => '2027-01',
            'nominal' => 50000,
        ]);

        // Generate payroll & verify slip has potongan_kegiatan = 50.000
        app(\App\Services\PayrollCalculationService::class)->generateForPeriod($periode);
        $slipA = PayrollItem::where('periode_payroll_id', $periode->id)->where('pegawai_id', $staffA->id)->firstOrFail();
        $this->assertSame(50000, (int) $slipA->potongan_kegiatan);

        // 4. HRD updates nominal to Rp 75.000 -> auto-syncs PotonganPegawai & open slip
        $this->actingAs($admin)
            ->put(route('kegiatan-wajib.update', $kegiatan), [
                'nama' => 'Pengajian Bulanan Isra Miraj',
                'tanggal' => '2027-01-06',
                'periode_kode' => '2027-01',
                'nominal_potongan' => 75000,
                'tempat' => 'Aula Ibnu Sina',
            ])
            ->assertRedirect(route('kegiatan-wajib.show', $kegiatan));

        $this->assertSame(75000, (int) $slipA->fresh()->potongan_kegiatan);

        // 5. Toggle Staff Alpha to Izin (Bebas Potong) -> slip potongan_kegiatan becomes 0
        $pesertaA = \App\Models\KegiatanWajibPeserta::where('kegiatan_wajib_id', $kegiatan->id)
            ->where('pegawai_id', $staffA->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('kegiatan-wajib.peserta.update', [$kegiatan, $pesertaA]), [
                'status' => \App\Models\KegiatanWajibPeserta::STATUS_IZIN,
                'keterangan' => 'Surat izin sakit',
            ])
            ->assertRedirect(route('kegiatan-wajib.show', $kegiatan));

        $this->assertSame(0, (int) $slipA->fresh()->potongan_kegiatan);

        // 6. Delete Kegiatan Wajib -> Staff Beta's potongan & slip also cleared
        $slipB = PayrollItem::where('periode_payroll_id', $periode->id)->where('pegawai_id', $staffB->id)->firstOrFail();
        $this->assertSame(75000, (int) $slipB->potongan_kegiatan);

        $this->actingAs($admin)
            ->delete(route('kegiatan-wajib.destroy', $kegiatan))
            ->assertRedirect(route('kegiatan-wajib.index'));

        $this->assertSame(0, (int) $slipB->fresh()->potongan_kegiatan);
    }
}
