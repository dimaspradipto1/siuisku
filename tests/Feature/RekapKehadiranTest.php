<?php

namespace Tests\Feature;

use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Models\PresensiHarian;
use App\Models\PresensiMesin;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Database\Seeders\JenisKehadiranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapKehadiranTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_rekap_combines_attendance_sources_and_omits_employees_without_records(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();

        $unitKerja = UnitKerja::create([
            'kode' => '171033',
            'nama' => 'Universitas Ibnu Sina',
        ]);
        $otherUnit = UnitKerja::create([
            'kode' => '171034',
            'nama' => 'Fakultas Teknik',
        ]);
        $pegawaiManualOverride = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai Manual',
            'unit_kerja_id' => $unitKerja->id,
        ]);
        $pegawaiAlpha = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai Alpha',
            'unit_kerja_id' => $unitKerja->id,
        ]);
        Pegawai::create([
            'nip' => '1000000003',
            'nama' => 'Citra Tanpa Presensi',
            'unit_kerja_id' => $otherUnit->id,
        ]);

        foreach ([
            ['2026-11-30', '08:00:00', 'Absensi Masuk'],
            ['2026-11-30', '16:00:00', 'Absensi Pulang'],
            ['2026-12-01', '08:10:00', 'Absensi Masuk'],
            ['2026-12-01', '16:00:00', 'Absensi Pulang'],
        ] as [$date, $time, $type]) {
            PresensiMesin::create([
                'pegawai_id' => $pegawaiManualOverride->id,
                'finger_id' => (string) $pegawaiManualOverride->id,
                'nama_pegawai' => $pegawaiManualOverride->nama,
                'tanggal_absensi' => $date,
                'jam_absensi' => $time,
                'tipe_absensi' => $type,
                'source_hash' => hash('sha256', $date.$time),
            ]);
        }

        PresensiHarian::create([
            'pegawai_id' => $pegawaiManualOverride->id,
            'nip' => $pegawaiManualOverride->nip,
            'nama_pegawai' => $pegawaiManualOverride->nama,
            'tanggal' => '2026-11-30',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'T')->value('id'),
        ]);

        PresensiHarian::create([
            'pegawai_id' => $pegawaiAlpha->id,
            'nip' => $pegawaiAlpha->nip,
            'nama_pegawai' => $pegawaiAlpha->nama,
            'tanggal' => '2026-11-30',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'A')->value('id'),
        ]);

        foreach ([
            ['2026-12-01', 'HL'],
            ['2026-12-02', 'T'],
            ['2026-12-03', 'PD'],
            ['2026-12-04', 'S'],
            ['2026-12-05', 'I'],
            ['2026-12-06', 'C'],
            ['2026-12-07', 'D'],
        ] as [$date, $code]) {
            PresensiHarian::create([
                'pegawai_id' => $pegawaiAlpha->id,
                'nip' => $pegawaiAlpha->nip,
                'nama_pegawai' => $pegawaiAlpha->nama,
                'tanggal' => $date,
                'jenis_kehadiran_id' => JenisKehadiran::where('kode', $code)->value('id'),
            ]);
        }

        $pegawaiUnitLain = Pegawai::create([
            'nip' => '1000000004',
            'nama' => 'Dina Pegawai Unit Lain',
            'unit_kerja_id' => $otherUnit->id,
        ]);
        PresensiHarian::create([
            'pegawai_id' => $pegawaiUnitLain->id,
            'nip' => $pegawaiUnitLain->nip,
            'nama_pegawai' => $pegawaiUnitLain->nama,
            'tanggal' => '2026-12-01',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'H')->value('id'),
        ]);

        $this->get(route('rekap-kehadiran.index', [
            'tanggal_awal' => '2026-11-30',
            'tanggal_akhir' => '2026-12-07',
        ]))
            ->assertOk()
            ->assertSee('Rekapitulasi Presensi Pegawai')
            ->assertSee('Hari Kerja menghitung tanggal unik')
            ->assertSee('rekap-kehadiran-table');

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('rekap-kehadiran.index', [
                'tanggal_awal' => '2026-11-30',
                'tanggal_akhir' => '2026-12-07',
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('data.0.nip', $pegawaiManualOverride->nip)
            ->assertJsonPath('data.0.hari_kerja', 2)
            ->assertJsonPath('data.0.hadir', 1)
            ->assertJsonPath('data.0.terlambat', 1)
            ->assertJsonPath('data.1.nip', $pegawaiAlpha->nip)
            ->assertJsonPath('data.1.hari_kerja', 8)
            ->assertJsonPath('data.1.hadir_libur', 1)
            ->assertJsonPath('data.1.terlambat', 1)
            ->assertJsonPath('data.1.pulang_awal', 1)
            ->assertJsonPath('data.1.sakit', 1)
            ->assertJsonPath('data.1.izin', 1)
            ->assertJsonPath('data.1.alpha', 1)
            ->assertJsonPath('data.1.cuti', 1)
            ->assertJsonPath('data.1.lainnya', 1)
            ->assertJsonPath('data.2.nip', $pegawaiUnitLain->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('rekap-kehadiran.index', [
                'tanggal_awal' => '2026-11-30',
                'tanggal_akhir' => '2026-12-07',
                'unit_kerja_id' => $otherUnit->id,
                'draw' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiUnitLain->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('rekap-kehadiran.index', [
                'tanggal_awal' => '2026-12-08',
                'tanggal_akhir' => '2026-12-09',
                'draw' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_rekap_rejects_end_date_before_start_date_with_validation_message(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();

        $this->getJson(route('rekap-kehadiran.index', [
            'tanggal_awal' => '2026-12-02',
            'tanggal_akhir' => '2026-11-30',
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.tanggal_akhir.0', 'Tanggal akhir harus sama dengan atau sesudah tanggal awal.');
    }

    public function test_rekap_forbids_users_without_attendance_view_permission(): void
    {
        $role = Role::create([
            'kode' => 'rekap_viewer',
            'nama' => 'Rekap Viewer',
            'scope' => 'universitas',
        ]);
        $user = User::create([
            'name' => 'Viewer',
            'username' => 'viewer',
            'email' => 'viewer@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($user)->withSession(['active_role_id' => $role->id])
            ->get(route('rekap-kehadiran.index'))
            ->assertForbidden();
    }

    public function test_rekap_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('rekap-kehadiran.index'))
            ->assertRedirect(route('login'));
    }
}
