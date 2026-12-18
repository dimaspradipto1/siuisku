<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PeriodePayroll;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalPegawaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_user_sees_portal_pegawai_sidebar_and_own_payroll_only(): void
    {
        $this->seed(PayrollMasterSeeder::class);

        $staffA = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimas',
            'email' => 'dimas@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $staffB = User::create([
            'name' => 'Pegawai Lain',
            'username' => 'pegawailain',
            'email' => 'lain@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);

        $pegawaiA = Pegawai::create([
            'user_id' => $staffA->id,
            'nip' => '7770824839',
            'nama' => 'Dimas Pradipto',
            'email_perguruan_tinggi' => 'dimas@uis.ac.id',
        ]);
        $pegawaiB = Pegawai::create([
            'user_id' => $staffB->id,
            'nip' => '7770824999',
            'nama' => 'Pegawai Lain',
            'email_perguruan_tinggi' => 'lain@uis.ac.id',
        ]);

        $periode = PeriodePayroll::create([
            'kode' => '2026-10',
            'nama' => 'Payroll Oktober 2026',
            'tahun' => 2026,
            'bulan' => 10,
            'tanggal_mulai' => '2026-09-25',
            'tanggal_selesai' => '2026-10-25',
            'status' => 'final',
        ]);

        $slipA = PayrollItem::create([
            'periode_payroll_id' => $periode->id,
            'pegawai_id' => $pegawaiA->id,
            'nip' => $pegawaiA->nip,
            'nama_pegawai' => $pegawaiA->nama,
            'gaji_pokok' => 5100000,
            'penghasilan_bruto' => 5600000,
            'total_potongan' => 250000,
            'take_home_pay' => 5350000,
        ]);
        $slipB = PayrollItem::create([
            'periode_payroll_id' => $periode->id,
            'pegawai_id' => $pegawaiB->id,
            'nip' => $pegawaiB->nip,
            'nama_pegawai' => $pegawaiB->nama,
            'gaji_pokok' => 6000000,
            'penghasilan_bruto' => 6500000,
            'total_potongan' => 300000,
            'take_home_pay' => 6200000,
        ]);

        // Staff A sees Portal Pegawai menu, NOT Admin menus
        $this->actingAs($staffA)
            ->get(route('portal.biodata'))
            ->assertOk()
            ->assertSee('Biodata')
            ->assertSee('Riwayat Kehadiran')
            ->assertDontSee('Kegiatan Harian')
            ->assertSee('Payroll Saya')
            ->assertSee('Slip Gaji Saya')
            ->assertSee('Pinjaman Saya')
            ->assertSee('Data Riwayat')
            ->assertDontSee('Setting Kehadiran')
            ->assertDontSee('Pengaturan Modul');

        // Portal pages load cleanly
        $this->actingAs($staffA)->get(route('portal.kehadiran'))->assertOk();
        $this->actingAs($staffA)->get(route('portal.cuti'))->assertOk();
        $this->actingAs($staffA)->get(route('portal.izin'))->assertOk();
        $this->actingAs($staffA)->get(route('portal.pinjaman'))->assertOk();
        $this->actingAs($staffA)->get(route('portal.dokumen'))->assertOk();
        $this->actingAs($staffA)->get(route('portal.riwayat', 'kepegawaian'))->assertOk();

        // Staff A can see own slip, CANNOT see Staff B's slip (403)
        $this->actingAs($staffA)
            ->get(route('portal.slip-gaji'))
            ->assertOk()
            ->assertSee('Payroll Oktober 2026')
            ->assertSee('5.350.000')
            ->assertDontSee('6.200.000');

        $this->actingAs($staffA)->get(route('portal.slip-gaji.show', $slipA))->assertOk()->assertSee('Dimas Pradipto');
        $this->actingAs($staffA)->get(route('portal.slip-gaji.show', $slipB))->assertForbidden();

        // Staff A can open Edit Biodata mode and save their own biodata
        $this->actingAs($staffA)
            ->get(route('portal.biodata', ['edit' => 1]))
            ->assertOk()
            ->assertSee('Simpan')
            ->assertSee('Batal');

        $this->actingAs($staffA)
            ->put(route('portal.biodata.update'), [
                'nama' => 'Dimas Pradipto',
                'tempat_lahir' => 'Batam',
                'no_hp_utama' => '081234567890',
            ])
            ->assertRedirect(route('portal.biodata'));

        $this->assertDatabaseHas('pegawais', [
            'id' => $pegawaiA->id,
            'tempat_lahir' => 'Batam',
            'no_hp_utama' => '081234567890',
        ]);
    }

    public function test_staff_can_submit_cuti_with_nullable_pdf_document_and_owner_can_view_it(): void
    {
        Storage::fake('local');

        $staffA = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimas',
            'email' => 'dimas@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $staffB = User::create([
            'name' => 'Pegawai Lain',
            'username' => 'pegawailain',
            'email' => 'lain@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);

        $pegawaiA = Pegawai::create([
            'user_id' => $staffA->id,
            'nip' => '7770824839',
            'nama' => 'Dimas Pradipto',
            'email_perguruan_tinggi' => 'dimas@uis.ac.id',
        ]);
        Pegawai::create([
            'user_id' => $staffB->id,
            'nip' => '7770824999',
            'nama' => 'Pegawai Lain',
            'email_perguruan_tinggi' => 'lain@uis.ac.id',
        ]);

        $jenisCuti = JenisCuti::create([
            'kode' => 'CT-THN',
            'nama' => 'Cuti Tahunan',
            'standar_cuti_hari' => 12,
        ]);

        // 1. Submit cuti WITHOUT PDF (nullable)
        $this->actingAs($staffA)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-12',
                'alasan' => 'Keperluan keluarga',
            ])
            ->assertRedirect();

        $cutiTanpaPdf = PengajuanCuti::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertNull($cutiTanpaPdf->dokumen_path);
        $this->assertSame('Keperluan keluarga', $cutiTanpaPdf->keperluan);

        // 2. Submit cuti WITH PDF
        $pdf = UploadedFile::fake()->create('surat-cuti.pdf', 120, 'application/pdf');
        $this->actingAs($staffA)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-15',
                'tanggal_selesai' => '2026-12-16',
                'alasan' => 'Cuti dengan surat dokter',
                'dokumen' => $pdf,
            ])
            ->assertRedirect();

        $cutiDenganPdf = PengajuanCuti::where('pegawai_id', $pegawaiA->id)
            ->whereNotNull('dokumen_path')
            ->firstOrFail();

        Storage::disk('local')->assertExists($cutiDenganPdf->dokumen_path);

        // Owner can view PDF, other staff gets 403
        $this->actingAs($staffA)
            ->get(route('portal.cuti.dokumen', $cutiDenganPdf))
            ->assertOk();

        $this->actingAs($staffB)
            ->get(route('portal.cuti.dokumen', $cutiDenganPdf))
            ->assertForbidden();

        // 3. Reject non-PDF file
        $jpg = UploadedFile::fake()->create('foto.jpg', 50, 'image/jpeg');
        $this->actingAs($staffA)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-21',
                'alasan' => 'Salah format',
                'dokumen' => $jpg,
            ])
            ->assertSessionHasErrors('dokumen');

        // 4. Absen Masuk then Absen Pulang
        $this->actingAs($staffA)->post(route('portal.kehadiran.absen'))->assertRedirect();
        $presensi = \App\Models\PresensiHarian::where('pegawai_id', $pegawaiA->id)->firstOrFail();
        $this->assertNotNull($presensi->jam_datang);
        $this->assertNull($presensi->jam_pulang);

        $this->actingAs($staffA)->post(route('portal.kehadiran.absen'))->assertRedirect();
        $presensi->refresh();
        $this->assertNotNull($presensi->jam_pulang);
    }

    public function test_staff_can_add_view_and_delete_own_dokumen_internal_only(): void
    {
        Storage::fake('local');

        $staffA = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimasdoc',
            'email' => 'dimasdoc@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $staffB = User::create([
            'name' => 'Staff Lain',
            'username' => 'laindoc',
            'email' => 'laindoc@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);

        Pegawai::create(['user_id' => $staffA->id, 'nip' => '111222', 'nama' => 'Dimas Pradipto']);
        Pegawai::create(['user_id' => $staffB->id, 'nip' => '333444', 'nama' => 'Staff Lain']);

        $pdf = UploadedFile::fake()->create('sk-tugas.pdf', 120, 'application/pdf');
        $this->actingAs($staffA)
            ->post(route('portal.dokumen.store'), [
                'no_dokumen' => '012/ST/UIS/2026',
                'nama_dokumen' => 'SK Panitia Wisuda 2026',
                'tanggal_dokumen' => '2026-12-16',
                'jenis_dokumen' => 'Surat Tugas',
                'menu_referensi' => 'Penunjang Lain',
                'tingkat' => 'Universitas',
                'uraian_singkat' => 'Pelatihan Laravel',
                'file' => $pdf,
            ])
            ->assertRedirect(route('portal.dokumen'));

        $doc = \App\Models\DokumenInternal::where('user_id', $staffA->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);

        // Staff A sees own doc and can open file
        $this->actingAs($staffA)->get(route('portal.dokumen'))->assertOk()->assertSee('SK Panitia Wisuda 2026');
        $this->actingAs($staffA)->get(route('portal.dokumen.file', $doc))->assertOk();

        // Staff B cannot see, open, or delete Staff A's doc
        $this->actingAs($staffB)->get(route('portal.dokumen'))->assertOk()->assertDontSee('SK Panitia Wisuda 2026');
        $this->actingAs($staffB)->get(route('portal.dokumen.file', $doc))->assertForbidden();
        $this->actingAs($staffB)->delete(route('portal.dokumen.destroy', $doc))->assertForbidden();

        // Staff A can delete own unapproved doc & file is deleted from storage
        $storedPath = $doc->file_path;
        $this->actingAs($staffA)->delete(route('portal.dokumen.destroy', $doc))->assertRedirect(route('portal.dokumen'));
        $this->assertDatabaseMissing('dokumen_internals', ['id' => $doc->id]);
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_dosen_menus_are_hidden_for_staff_and_visible_for_dosen_role(): void
    {
        $modul = \App\Models\Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true]);
        $roleStaff = \App\Models\Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);
        $roleDosen = \App\Models\Role::firstOrCreate(['kode' => 'dosen'], ['nama' => 'Dosen', 'scope' => 'self']);

        $staff = User::create(['name' => 'Tendik A', 'username' => 'tendika', 'email' => 'tendika@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $dosen = User::create(['name' => 'Dosen A', 'username' => 'dosena', 'email' => 'dosena@uis.ac.id', 'roles' => 'dosen', 'password' => 'password']);

        \App\Models\UserRole::create(['user_id' => $staff->id, 'role_id' => $roleStaff->id, 'modul_id' => $modul->id]);
        \App\Models\UserRole::create(['user_id' => $dosen->id, 'role_id' => $roleDosen->id, 'modul_id' => $modul->id]);

        Pegawai::create(['user_id' => $staff->id, 'nip' => '555001', 'nama' => 'Tendik A']);
        Pegawai::create(['user_id' => $dosen->id, 'nip' => '555002', 'nama' => 'Dosen A']);

        // Staff does NOT see Dosen menus and gets 403 on Dosen-only riwayat sections
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pelaksanaan Penelitian')
            ->assertDontSee('Pelaksanaan Pengabdian')
            ->assertDontSee('Jabatan Fungsional');

        $this->actingAs($staff)->get(route('portal.riwayat', 'penelitian'))->assertForbidden();
        $this->actingAs($staff)->get(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'homebase']))->assertForbidden();

        // Dosen DOES see ONLY Dosen/Tridharma menus (no Staff Kehadiran/Payroll/Keluarga/Dokumen)
        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Biodata Dosen')
            ->assertSee('Karir Dosen')
            ->assertSee('Homebase')
            ->assertSee('Jabatan Fungsional')
            ->assertSee('Kompetensi')
            ->assertSee('Pelaksanaan Pendidikan')
            ->assertSee('Pelaksanaan Penelitian')
            ->assertSee('Pelaksanaan Pengabdian')
            ->assertSee('Penunjang')
            ->assertDontSee('<span class="nav-text">Payroll Saya</span>', false)
            ->assertDontSee('<span class="nav-text">Dokumen Internal</span>', false)
            ->assertDontSee('<span class="nav-text">Keluarga</span>', false)
            ->assertDontSee('<span class="nav-text">Kehadiran</span>', false);

        $this->actingAs($dosen)->get(route('portal.riwayat', 'penelitian'))->assertOk();
        $this->actingAs($dosen)->get(route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'homebase']))->assertOk();
    }

    public function test_cuti_accumulates_max_12_days_per_year_and_blocks_until_next_year(): void
    {
        $staff = User::create([
            'name' => 'Staff Cuti Cap',
            'username' => 'staffcuticap',
            'email' => 'staffcuticap@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '888001',
            'nama' => 'Staff Cuti Cap',
        ]);
        $jenis = JenisCuti::create([
            'kode' => 'CT-CAP',
            'nama' => 'Cuti Tahunan',
            'standar_cuti' => 0,
        ]);

        // 1. First request: 5 working days (Mon 2026-01-05 to Fri 2026-01-09) -> total 5/12
        $this->actingAs($staff)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-01-05',
                'tanggal_selesai' => '2026-01-09',
                'alasan' => 'Cuti 1',
            ])
            ->assertRedirect(route('portal.cuti'));

        // 2. Second request: 7 working days (Mon 2026-02-02 to Tue 2026-02-10) -> total 12/12
        $this->actingAs($staff)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-02-02',
                'tanggal_selesai' => '2026-02-10',
                'alasan' => 'Cuti 2',
            ])
            ->assertRedirect(route('portal.cuti'));

        // 3. Third request in 2026 (1 day) -> BLOCKED (must wait until 2027)
        $this->actingAs($staff)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-03-02',
                'tanggal_selesai' => '2026-03-02',
                'alasan' => 'Cuti melebihi 12 hari',
            ])
            ->assertSessionHasErrors('tanggal_mulai');

        // 4. Request in 2027 -> ALLOWED (new calendar year resets quota)
        $this->actingAs($staff)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-01-05',
                'alasan' => 'Cuti tahun 2027',
            ])
            ->assertRedirect(route('portal.cuti'));

        $this->assertSame(3, PengajuanCuti::where('pegawai_id', $pegawai->id)->count());
    }

    public function test_staff_can_manage_own_keluarga_data_and_cannot_touch_others(): void
    {
        $staff = User::create([
            'name' => 'Staff Keluarga',
            'username' => 'staffkeluarga',
            'email' => 'staffkeluarga@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '202699001',
            'nama' => 'Staff Keluarga',
            'email_perguruan_tinggi' => 'staffkeluarga@uis.ac.id',
        ]);

        // View Pasangan page: tanpa Status Validasi & tanpa tombol filter Semua
        $this->actingAs($staff)
            ->get(route('portal.riwayat', ['section' => 'keluarga', 'sub' => 'pasangan']))
            ->assertOk()
            ->assertSee('Tambah Pasangan')
            ->assertDontSee('Status Validasi')
            ->assertDontSee('href="'.route('portal.riwayat', ['section' => 'keluarga']).'"', false);

        // Create Pasangan
        $this->actingAs($staff)
            ->post(route('portal.keluarga.store'), [
                'hubungan' => 'pasangan',
                'status_hubungan' => 'Istri',
                'nama' => 'Siti Aminah',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Batam',
                'tanggal_lahir' => '1992-05-10',
                'kartu_nikah' => 'KN-2020-001',
                'pekerjaan' => 'Guru',
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'keluarga', 'sub' => 'pasangan']));

        $record = \App\Models\KeluargaPegawai::where('pegawai_id', $pegawai->id)->sole();
        $this->assertSame('Siti Aminah', $record->nama);
        $this->assertSame(\App\Models\KeluargaPegawai::STATUS_DISETUJUI, $record->status);
        $this->assertSame('KN-2020-001', $record->kartu_nikah);

        // Update Pasangan
        $this->actingAs($staff)
            ->put(route('portal.keluarga.update', $record), [
                'hubungan' => 'pasangan',
                'status_hubungan' => 'Istri',
                'nama' => 'Siti Aminah S.Pd',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Batam',
                'tanggal_lahir' => '1992-05-10',
                'kartu_nikah' => 'KN-2020-002',
                'pekerjaan' => 'Dosen',
            ])
            ->assertRedirect(route('portal.riwayat', ['section' => 'keluarga', 'sub' => 'pasangan']));

        $this->assertSame('Siti Aminah S.Pd', $record->refresh()->nama);

        // Delete own record
        $this->actingAs($staff)
            ->delete(route('portal.keluarga.destroy', $record))
            ->assertRedirect(route('portal.riwayat', ['section' => 'keluarga', 'sub' => 'pasangan']));
        $this->assertDatabaseMissing('keluarga_pegawais', ['id' => $record->id]);

        // Cannot edit/delete another staff's keluarga record
        $otherPegawai = Pegawai::create(['nip' => '99887766', 'nama' => 'Pegawai Lain']);
        $otherKeluarga = \App\Models\KeluargaPegawai::create([
            'pegawai_id' => $otherPegawai->id,
            'hubungan' => 'orang_tua',
            'nama' => 'Ayah Lain',
            'jenis_kelamin' => 'L',
            'status' => \App\Models\KeluargaPegawai::STATUS_DISETUJUI,
        ]);
        $this->actingAs($staff)
            ->delete(route('portal.keluarga.destroy', $otherKeluarga))
            ->assertForbidden();
    }

    public function test_uploading_kk_pdf_in_dokumen_internal_auto_populates_keluarga_and_no_kk(): void
    {
        Storage::fake('local');

        $staff = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimaskk',
            'email' => 'dimaskk@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '202699002',
            'nama' => 'Dimas Pradipto',
            'no_ktp' => '2171021506900001',
            'email_perguruan_tinggi' => 'dimaskk@uis.ac.id',
        ]);

        // Buat PDF valid sederhana berisi teks Kartu Keluarga (Tabel 1 + Tabel 2)
        $kkLines = [
            'KARTU KELUARGA',
            'No. 2171021203200009',
            '1 DIMAS PRADIPTO 2171021506900001 LAKI-LAKI BATAM 15-06-1990 ISLAM STRATA I KARYAWAN SWASTA O',
            '2 SITI AMINAH 2171025005920002 PEREMPUAN PADANG 10-05-1992 ISLAM STRATA I MENGURUS RUMAH TANGGA A',
            '3 AHMAD ZAKI 2171021003180003 LAKI-LAKI BATAM 10-03-2018 ISLAM BELUM SEKOLAH BELUM/TIDAK BEKERJA O',
            '1 KAWIN TERCATAT 12-12-2015 KEPALA KELUARGA WNI - - HENDRA WIJAYA RINA SARI',
            '2 KAWIN TERCATAT 12-12-2015 ISTRI WNI - - BUDI SANTOSO DEWI LESTARI',
            '3 BELUM KAWIN - ANAK WNI - - DIMAS PRADIPTO SITI AMINAH',
        ];
        $pdfBinary = $this->buildMinimalPdf($kkLines);
        $uploadedPdf = UploadedFile::fake()->createWithContent('KK_Dimas.pdf', $pdfBinary);

        $this->actingAs($staff)
            ->post(route('portal.dokumen.store'), [
                'nama_dokumen' => 'Kartu Keluarga (KK)',
                'file' => $uploadedPdf,
            ])
            ->assertRedirect(route('portal.dokumen'))
            ->assertSessionHas('success');

        $this->assertSame('2171021203200009', $pegawai->refresh()->no_kk);

        $pasangan = \App\Models\KeluargaPegawai::where('pegawai_id', $pegawai->id)->where('hubungan', 'pasangan')->sole();
        $this->assertSame('Siti Aminah', $pasangan->nama);
        $this->assertSame('P', $pasangan->jenis_kelamin);
        $this->assertSame('Padang', $pasangan->tempat_lahir);
        $this->assertSame('1992-05-10', $pasangan->tanggal_lahir?->toDateString());

        $anak = \App\Models\KeluargaPegawai::where('pegawai_id', $pegawai->id)->where('hubungan', 'anak')->sole();
        $this->assertSame('Ahmad Zaki', $anak->nama);
        $this->assertSame('L', $anak->jenis_kelamin);
        $this->assertSame('2018-03-10', $anak->tanggal_lahir?->toDateString());

        $orangTuas = \App\Models\KeluargaPegawai::where('pegawai_id', $pegawai->id)
            ->where('hubungan', 'orang_tua')
            ->pluck('nama')
            ->all();
        $this->assertContains('Hendra Wijaya', $orangTuas);
        $this->assertContains('Rina Sari', $orangTuas);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildMinimalPdf(array $lines): string
    {
        $streamParts = [];
        $y = 760;
        foreach ($lines as $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $streamParts[] = "BT /F1 10 Tf 40 {$y} Td ({$escaped}) Tj ET";
            $y -= 16;
        }
        $stream = implode("\n", $streamParts);
        $len = strlen($stream);

        $objs = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objs) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objs); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }
}
