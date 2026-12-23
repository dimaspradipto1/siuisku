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
}
