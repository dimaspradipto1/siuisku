<?php

namespace Tests\Feature;

use App\Models\JenisPinjaman;
use App\Models\LevelTunjanganStruktural;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\PeriodePayroll;
use App\Models\PinjamanPegawai;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollProcessTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_payroll_lifecycle_generate_adjust_slip_export_and_finalize(): void
    {
        $this->seed(PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $pegawai = Pegawai::create([
            'nip' => '39204100529',
            'nama' => 'Budi Cahyono',
            'gelar_belakang' => 'S.Kom',
        ]);

        // 1. Sync profile
        $this->actingAs($admin)
            ->post(route('payroll-profile.sync'))
            ->assertRedirect(route('payroll-profile.index'));

        $profile = PegawaiPayrollProfile::query()->where('pegawai_id', $pegawai->id)->firstOrFail();
        $tk0 = StatusPajak::query()->where('kode', 'TK/0')->firstOrFail();
        $lv9 = LevelTunjanganStruktural::query()->where('level', 9)->firstOrFail();
        $sd = SumberDana::query()->where('kode', 'YYS-OPS')->firstOrFail();

        // Update profile to S1, 0 years, TK/0, Lv.9
        $this->actingAs($admin)
            ->put(route('payroll-profile.update', $profile), [
                'jenjang_pendidikan' => 'S1',
                'tmt_kerja' => '2026-08-01',
                'status_pajak_id' => $tk0->id,
                'level_struktural_id' => $lv9->id,
                'sumber_dana_id' => $sd->id,
                'jumlah_anak' => 0,
                'tunjangan_transport' => 200000,
                'tunjangan_rumah' => 200000,
                'potongan_infaq' => 0,
                'ikut_bpjs' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        // 2. Add a loan (Pinjaman Yayasan)
        $jenisYayasan = JenisPinjaman::query()->where('kode', 'P-YYS')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('pinjaman-pegawai.store'), [
                'pegawai_id' => $pegawai->id,
                'jenis_pinjaman_id' => $jenisYayasan->id,
                'tanggal_pinjam' => '2026-09-10',
                'mulai_potong_periode' => '2026-10',
                'pokok_pinjaman' => 1200000,
                'tenor_bulan' => 12,
                'cicilan_per_bulan' => 100000,
            ])
            ->assertRedirect(route('pinjaman-pegawai.index'));

        $loan = PinjamanPegawai::query()->sole();

        // 3. Create Oktober 2026 period (25 Sep - 25 Okt) and Generate Payroll
        $periode = PeriodePayroll::create([
            'kode' => '2026-10',
            'nama' => 'Payroll Oktober 2026',
            'tahun' => 2026,
            'bulan' => 10,
            'tanggal_mulai' => '2026-09-25',
            'tanggal_selesai' => '2026-10-25',
            'tanggal_bayar' => '2026-10-30',
            'sumber_dana_id' => $sd->id,
            'status' => 'draft',
        ]);

        $this->actingAs($admin)
            ->post(route('proses-payroll.generate', $periode))
            ->assertRedirect(route('proses-payroll.index', ['periode_id' => $periode->id]));

        $item = PayrollItem::query()->where('periode_payroll_id', $periode->id)->where('pegawai_id', $pegawai->id)->firstOrFail();
        $this->assertSame(4750000, $item->gaji_pokok);
        $this->assertSame(95000, $item->tunjangan_fungsional); // 2% x 4,750,000
        $this->assertSame(5245000, $item->penghasilan_bruto);
        $this->assertSame(45000, $item->iuran_bpjs_kes); // Level 9 fixed Rp 45,000
        $this->assertSame(10000, $item->potongan_pengajian);
        $this->assertSame(100000, $item->potongan_pinjaman_yayasan);

        // 4. Adjust manual insentif
        $this->actingAs($admin)
            ->put(route('proses-payroll.item.update', $item), [
                'insentif' => 500000,
                'potongan_lainnya' => 0,
                'catatan' => 'Honor panitia',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame(5745000, $item->penghasilan_bruto);

        // 5. Slip Gaji & Export Excel
        $this->actingAs($admin)
            ->get(route('proses-payroll.slip', $item))
            ->assertOk()
            ->assertSee('Budi Cahyono')
            ->assertSee('Payroll Oktober 2026');

        $this->actingAs($admin)
            ->get(route('proses-payroll.export', $periode))
            ->assertOk()
            ->assertDownload('rekap-payroll-2026-10.xlsx');

        // 6. Finalize & verify loan deduction + lock
        $this->actingAs($admin)
            ->post(route('proses-payroll.finalize', $periode))
            ->assertRedirect(route('proses-payroll.index', ['periode_id' => $periode->id]));

        $periode->refresh();
        $loan->refresh();
        $this->assertSame('final', $periode->status);
        $this->assertSame(100000, $loan->total_terbayar);
        $this->assertSame(1100000, $loan->sisa_pinjaman);
    }

    public function test_custom_basic_gaji_override_and_excel_import_affect_payroll_calculation(): void
    {
        $this->seed(\Database\Seeders\PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $pegawaiA = \App\Models\Pegawai::create(['nip' => '20261001', 'nama' => 'Staf Gaji Khusus']);
        $pegawaiB = \App\Models\Pegawai::create(['nip' => '20261002', 'nama' => 'Staf Skala MKG']);

        $this->actingAs($admin)->post(route('payroll-profile.sync'))->assertRedirect();

        $profileA = \App\Models\PegawaiPayrollProfile::where('pegawai_id', $pegawaiA->id)->sole();
        $profileB = \App\Models\PegawaiPayrollProfile::where('pegawai_id', $pegawaiB->id)->sole();

        // Set Basic Gaji Khusus via form update
        $this->actingAs($admin)
            ->put(route('payroll-profile.update', $profileA), [
                'jenjang_pendidikan' => 'S1',
                'gaji_pokok_override' => 5250000,
                'tmt_kerja' => '2024-01-01',
                'status_pajak_id' => $profileA->status_pajak_id,
                'level_struktural_id' => $profileA->level_struktural_id,
                'sumber_dana_id' => $profileA->sumber_dana_id,
                'jumlah_anak' => 0,
                'tunjangan_transport' => 200000,
                'tunjangan_rumah' => 200000,
                'potongan_infaq' => 0,
                'ikut_bpjs' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(5250000, $profileA->refresh()->gaji_pokok_override);
        $this->assertSame('khusus', $profileA->resolvedBasicGaji()['sumber']);
        $this->assertSame('mkg', $profileB->resolvedBasicGaji()['sumber']);

        // Generate payroll -> Pegawai A harus pakai 5.250.000, Pegawai B pakai Skala MKG
        $periode = \App\Models\PeriodePayroll::firstOrCreate(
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

        app(\App\Services\PayrollCalculationService::class)->generateForPeriod($periode);

        $itemA = \App\Models\PayrollItem::where('periode_payroll_id', $periode->id)->where('pegawai_id', $pegawaiA->id)->sole();
        $itemB = \App\Models\PayrollItem::where('periode_payroll_id', $periode->id)->where('pegawai_id', $pegawaiB->id)->sole();
        $this->assertSame(5250000, (int) $itemA->gaji_pokok);
        $this->assertSame($profileB->resolvedBasicGaji(\Carbon\Carbon::parse('2026-12-25'))['mkg_nominal'], (int) $itemB->gaji_pokok);

        // Template Excel download
        $this->actingAs($admin)
            ->get(route('payroll-profile.template'))
            ->assertOk();

        // Import CSV/Excel: ubah Pegawai B jadi 4.800.000 & reset Pegawai A ke MKG (0)
        $csv = "NUP,Nama Pegawai,Basic Gaji Khusus (Rp)\n20261001,Staf Gaji Khusus,0\n20261002,Staf Skala MKG,4800000\n";
        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('basic_gaji.csv', $csv);

        $this->actingAs($admin)
            ->post(route('payroll-profile.import-basic-gaji'), ['file' => $upload])
            ->assertRedirect(route('payroll-profile.index'))
            ->assertSessionHas('success');

        $this->assertNull($profileA->refresh()->gaji_pokok_override);
        $this->assertSame(4800000, $profileB->refresh()->gaji_pokok_override);
    }

    public function test_updating_profile_auto_syncs_open_slip_and_shows_on_portal_profil_gaji_saya(): void
    {
        $this->seed(\Database\Seeders\PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $staff = User::create([
            'name' => 'Dr. Muhammad Ropianto, M.Kom.',
            'username' => 'ropianto_sync_test',
            'email' => 'ropianto.sync@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = \App\Models\Pegawai::create([
            'user_id' => $staff->id,
            'nip' => '1014059002',
            'nama' => 'Dr. Muhammad Ropianto, M.Kom.',
            'email_perguruan_tinggi' => 'ropianto.sync@uis.ac.id',
        ]);

        $this->actingAs($admin)->post(route('payroll-profile.sync'))->assertRedirect();
        $profile = \App\Models\PegawaiPayrollProfile::where('pegawai_id', $pegawai->id)->sole();

        $openPeriode = \App\Models\PeriodePayroll::firstOrCreate(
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
        app(\App\Services\PayrollCalculationService::class)->generateForPeriod($openPeriode);

        // Admin mengubah Basic Gaji menjadi Rp 9.500.000
        $this->actingAs($admin)
            ->put(route('payroll-profile.update', $profile), [
                'jenjang_pendidikan' => 'S3',
                'gaji_pokok_override' => 9500000,
                'tmt_kerja' => '2020-01-01',
                'status_pajak_id' => $profile->status_pajak_id,
                'level_struktural_id' => $profile->level_struktural_id,
                'sumber_dana_id' => $profile->sumber_dana_id,
                'jumlah_anak' => 2,
                'status_kawin' => 1,
                'tunjangan_transport' => 200000,
                'tunjangan_rumah' => 200000,
                'potongan_infaq' => 0,
                'ikut_bpjs' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect();

        // Slip gaji pada periode terbuka (simulasi) otomatis terhitung ulang menjadi Rp 9.500.000
        $item = \App\Models\PayrollItem::where('periode_payroll_id', $openPeriode->id)
            ->where('pegawai_id', $pegawai->id)
            ->sole();
        $this->assertSame(9500000, (int) $item->gaji_pokok);

        // Staff melihat Profil Gaji Saya & Slip Gaji Saya langsung tampil Rp 9.500.000
        $this->actingAs($staff)
            ->get(route('portal.profil-gaji'))
            ->assertOk()
            ->assertSee('Profil Gaji Saya')
            ->assertSee('9.500.000')
            ->assertSee('SK / Khusus');

        $this->actingAs($staff)
            ->get(route('portal.slip-gaji'))
            ->assertOk()
            ->assertSee(number_format((int) $item->take_home_pay, 0, ',', '.'));
    }

    public function test_admin_or_keuangan_can_unlock_finalized_payroll_period_and_rollback_loan_deduction(): void
    {
        $this->seed(\Database\Seeders\PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $pegawai = \App\Models\Pegawai::create(['nip' => '20268801', 'nama' => 'Pegawai Pinjaman Unlock']);
        $this->actingAs($admin)->post(route('payroll-profile.sync'))->assertRedirect();

        $jenisPinjaman = \App\Models\JenisPinjaman::firstOrCreate(
            ['kode' => 'KOP'],
            ['nama' => 'Pinjaman Koperasi', 'sumber_pinjaman' => 'yayasan', 'maks_tenor_bulan' => 12, 'bunga_persen' => 0, 'is_active' => true]
        );
        $loan = \App\Models\PinjamanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'jenis_pinjaman_id' => $jenisPinjaman->id,
            'tanggal_pinjam' => '2026-10-01',
            'mulai_potong_periode' => '2026-12',
            'potong_gaji' => true,
            'potong_insentif' => false,
            'pokok_pinjaman' => 1000000,
            'tenor_bulan' => 2,
            'cicilan_per_bulan' => 500000,
            'total_terbayar' => 0,
            'sisa_pinjaman' => 1000000,
            'denda_per_bulan' => 100000,
            'status' => \App\Models\PinjamanPegawai::STATUS_AKTIF,
        ]);

        $periode = \App\Models\PeriodePayroll::firstOrCreate(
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
        $this->actingAs($admin)->post(route('proses-payroll.finalize', $periode))->assertRedirect();

        $this->assertSame('final', $periode->refresh()->status);
        $this->assertSame(500000, (int) $loan->refresh()->sisa_pinjaman);
        $this->assertSame(500000, (int) $loan->total_terbayar);

        // Buka kunci -> status kembali simulasi & cicilan pinjaman dikembalikan
        $this->actingAs($admin)
            ->post(route('proses-payroll.unlock', $periode))
            ->assertRedirect(route('proses-payroll.index', ['periode_id' => $periode->id]))
            ->assertSessionHas('success');

        $this->assertSame('simulasi', $periode->refresh()->status);
        $this->assertSame(1000000, (int) $loan->refresh()->sisa_pinjaman);
        $this->assertSame(0, (int) $loan->total_terbayar);
        $this->assertDatabaseHas('activity_logs', ['title' => 'Membuka Kunci Periode Payroll']);

        // Setelah dibuka kunci, bisa dihitung ulang lagi
        $this->actingAs($admin)
            ->post(route('proses-payroll.generate', $periode))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Payroll',
            'username' => 'admin_payroll_proc',
            'email' => 'payroll_proc@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
    }
}
