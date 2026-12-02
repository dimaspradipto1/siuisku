<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PenandatanganPayroll;
use App\Models\PeriodePayroll;
use App\Models\SkalaGajiPokok;
use App\Models\TarifTerBulanan;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_master_seeder_and_all_seven_pages_work(): void
    {
        $this->seed(PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $this->assertSame(4750000, SkalaGajiPokok::lookupGajiPokok('S1', 0));
        $this->assertSame(4845000, SkalaGajiPokok::lookupGajiPokok('S1', 3));
        $this->assertSame(7200000, SkalaGajiPokok::lookupGajiPokok('S3', 35));
        $this->assertSame(0.75, TarifTerBulanan::lookupTarif('A', 6000000));
        $this->assertSame(0.0, TarifTerBulanan::lookupTarif('B', 6000000));

        $this->actingAs($admin)->get(route('status-pajak.index'))->assertOk()->assertSee('TK/0')->assertSee('K/3');
        $this->actingAs($admin)->get(route('periode-payroll.index'))->assertOk()->assertSee('Periode Payroll');
        $this->actingAs($admin)->get(route('sumber-dana.index'))->assertOk()->assertSee('Kas Yayasan Operasional');
        $this->actingAs($admin)->get(route('komponen-gaji.index'))->assertOk()->assertSee('Gaji Pokok')->assertSee('PPh 21');
        $this->actingAs($admin)->get(route('skala-gaji.index'))->assertOk()->assertSee('Matriks Skala GP')->assertSee('Rektor');
        $this->actingAs($admin)->get(route('potongan-rutin.index'))->assertOk()->assertSee('Potongan Pengajian Bulanan');
        $this->actingAs($admin)->get(route('jenis-pinjaman.index'))->assertOk()->assertSee('Pinjaman Yayasan');
    }

    public function test_periode_payroll_creates_cutoff_25_to_25_and_protects_locked_periods(): void
    {
        $this->seed(PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('periode-payroll.store'), [
                'tahun' => 2027,
                'bulan' => 1,
            ])
            ->assertRedirect(route('periode-payroll.index'));

        $periode = PeriodePayroll::query()->where('kode', '2027-01')->firstOrFail();
        $this->assertSame('2026-12-25', $periode->tanggal_mulai->format('Y-m-d'));
        $this->assertSame('2027-01-25', $periode->tanggal_selesai->format('Y-m-d'));

        $periode->update(['status' => 'final']);

        $this->actingAs($admin)
            ->delete(route('periode-payroll.destroy', $periode))
            ->assertRedirect(route('periode-payroll.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($periode);
    }

    public function test_admin_can_update_parameter_and_create_payroll_references(): void
    {
        $this->seed(PayrollMasterSeeder::class);
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('sumber-dana.store'), [
                'kode' => 'DANA-TEST',
                'nama' => 'Dana Operasional Khusus',
                'metode_pembayaran' => 'transfer_bank',
            ])
            ->assertRedirect(route('sumber-dana.index'));

        $this->assertDatabaseHas('sumber_danas', ['kode' => 'DANA-TEST']);

        $this->actingAs($admin)
            ->post(route('potongan-rutin.store'), [
                'kode' => 'KOP-WAJIB',
                'nama' => 'Simpanan Wajib Koperasi',
                'cakupan' => 'semua_pegawai',
                'tipe_nilai' => 'nominal',
                'nilai' => 50000,
            ])
            ->assertRedirect(route('potongan-rutin.index'));

        $this->assertDatabaseHas('potongan_rutins', ['kode' => 'KOP-WAJIB', 'nilai' => 50000]);

        $this->actingAs($admin)
            ->post(route('jenis-pinjaman.store'), [
                'kode' => 'P-DARURAT',
                'nama' => 'Pinjaman Kesehatan',
                'maks_tenor_bulan' => 12,
                'bunga_persen' => 0,
            ])
            ->assertRedirect(route('jenis-pinjaman.index'));

        $this->assertDatabaseHas('jenis_pinjamans', ['kode' => 'P-DARURAT']);
    }

    public function test_admin_can_manage_penandatangan_slip_from_pegawai_or_user_with_optional_ttd(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $pegawai = Pegawai::create([
            'nip' => '7770123456',
            'nama' => 'Maya Novitasari',
            'gelar_belakang' => 'S.KOM., MM',
        ]);

        // 1. Create from Pegawai without TTD (nullable)
        $this->actingAs($admin)
            ->post(route('penandatangan-slip.store'), [
                'pegawai_id' => $pegawai->id,
                'jabatan' => 'Bendahara Yayasan',
                'is_default' => 1,
            ])
            ->assertRedirect(route('penandatangan-slip.index'));

        $signer1 = PenandatanganPayroll::query()->firstOrFail();
        $this->assertSame('Maya Novitasari, S.KOM., MM', $signer1->nama);
        $this->assertNull($signer1->ttd_path);
        $this->assertTrue($signer1->is_default);

        // 2. Create from User with uploaded TTD PNG and set as new default
        $ttdFile = UploadedFile::fake()->image('ttd.png', 200, 80);
        $this->actingAs($admin)
            ->post(route('penandatangan-slip.store'), [
                'user_id' => $admin->id,
                'jabatan' => 'Kepala BAUK',
                'ttd' => $ttdFile,
                'is_default' => 1,
            ])
            ->assertRedirect(route('penandatangan-slip.index'));

        $signer1->refresh();
        $signer2 = PenandatanganPayroll::query()->where('id', '!=', $signer1->id)->firstOrFail();
        $this->assertFalse($signer1->is_default);
        $this->assertTrue($signer2->is_default);
        $this->assertNotNull($signer2->ttd_path);
        Storage::disk('local')->assertExists($signer2->ttd_path);

        $this->actingAs($admin)->get(route('penandatangan-slip.ttd', $signer2))->assertOk();
        $this->actingAs($admin)->get(route('penandatangan-slip.index'))->assertOk()->assertSee('Maya Novitasari, S.KOM., MM');
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Payroll',
            'username' => 'admin_payroll',
            'email' => 'payroll@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
    }
}
