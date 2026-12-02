<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PeriodePayroll;
use App\Models\User;
use Database\Seeders\PayrollMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Kegiatan Harian')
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
}
