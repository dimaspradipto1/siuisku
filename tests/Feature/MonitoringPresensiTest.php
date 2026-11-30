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

class MonitoringPresensiTest extends TestCase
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

    public function test_monitoring_lists_manual_and_machine_attendance_with_filters(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();
        $unitKerja = UnitKerja::create([
            'kode' => '171033',
            'nama' => 'Universitas Ibnu Sina',
        ]);
        $pegawaiFinger = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai Finger',
            'unit_kerja_id' => $unitKerja->id,
        ]);
        $pegawaiManual = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai Manual',
            'unit_kerja_id' => $unitKerja->id,
        ]);
        $pegawaiAlpha = Pegawai::create([
            'nip' => '1000000003',
            'nama' => 'Citra Pegawai Alpha',
            'unit_kerja_id' => $unitKerja->id,
        ]);

        foreach ([
            ['08:12:00', 'Absensi Masuk', 'monitoring-masuk', 'UIS_BATAM'],
            ['16:00:00', 'Absensi Pulang', 'monitoring-pulang', 'UIS_BATAM'],
        ] as [$time, $type, $hash, $office]) {
            PresensiMesin::create([
                'pegawai_id' => $pegawaiFinger->id,
                'finger_id' => (string) $pegawaiFinger->id,
                'nama_pegawai' => $pegawaiFinger->nama,
                'tanggal_absensi' => '2026-11-30',
                'jam_absensi' => $time,
                'tipe_absensi' => $type,
                'kantor' => $office,
                'source_hash' => hash('sha256', $hash),
            ]);
        }

        PresensiHarian::create([
            'pegawai_id' => $pegawaiManual->id,
            'nip' => $pegawaiManual->nip,
            'nama_pegawai' => $pegawaiManual->nama,
            'tanggal' => '2026-11-30',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'T')->value('id'),
            'jam_datang' => '14:30:00',
            'keterangan' => 'Rapat di luar kantor',
            'kantor' => 'Kampus Utama',
        ]);

        $this->get(route('monitoring-presensi.index', ['tanggal' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Daftar Monitoring Presensi')
            ->assertSee('Jam kerja ditampilkan')
            ->assertSee('UIS_BATAM')
            ->assertSee('Kampus Utama')
            ->assertSee('monitoring-presensi-table');

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', ['tanggal' => '2026-11-30', 'draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip)
            ->assertJsonPath('data.0.jam_kerja', '-')
            ->assertJsonPath('data.0.jam_masuk', '08:12')
            ->assertJsonPath('data.0.jam_keluar', '16:00')
            ->assertJsonPath('data.0.sumber_masuk', 'Mesin Finger')
            ->assertJsonPath('data.0.sumber_keluar', 'Mesin Finger')
            ->assertJsonPath('data.1.nip', $pegawaiManual->nip)
            ->assertJsonPath('data.1.jam_masuk', '14:30')
            ->assertJsonPath('data.1.sumber_masuk', 'Input Manual')
            ->assertJsonPath('data.1.catatan_masuk', 'Rapat di luar kantor')
            ->assertJsonPath('data.1.jam_keluar', '-');

        $this->assertStringContainsString('Hadir', $response->json('data.0.status_kehadiran'));
        $this->assertStringContainsString('Terlambat', $response->json('data.1.status_kehadiran'));

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'tanggal' => '2026-11-30',
                'unit_kerja_id' => $unitKerja->id,
                'status_id' => JenisKehadiran::where('kode', 'H')->value('id'),
                'lokasi' => 'UIS_BATAM',
                'draw' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'tanggal' => '2026-11-30',
                'status_id' => JenisKehadiran::where('kode', 'T')->value('id'),
                'lokasi' => 'Kampus Utama',
                'draw' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiManual->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'tanggal' => '2026-11-30',
                'status_id' => JenisKehadiran::where('kode', 'A')->value('id'),
                'draw' => 4,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', ['tanggal' => '2026-12-01', 'draw' => 5]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_monitoring_requires_attendance_view_permission(): void
    {
        $role = Role::create([
            'kode' => 'monitoring_viewer',
            'nama' => 'Monitoring Viewer',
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
            ->get(route('monitoring-presensi.index'))
            ->assertForbidden();
    }
}
