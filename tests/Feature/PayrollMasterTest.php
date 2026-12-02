<?php

namespace Tests\Feature;

use App\Models\PeriodePayroll;
use App\Models\SkalaGajiPokok;
use App\Models\TarifTerBulanan;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
