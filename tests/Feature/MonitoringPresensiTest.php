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
            ['2026-10-25', '08:12:00', 'Absensi Masuk', 'monitoring-masuk', 'UIS_BATAM'],
            ['2026-10-25', '16:00:00', 'Absensi Pulang', 'monitoring-pulang', 'UIS_BATAM'],
            ['2026-11-25', '08:15:00', 'Absensi Masuk', 'monitoring-masuk-end', 'UIS_BATAM'],
            ['2026-11-25', '17:00:00', 'Absensi Pulang', 'monitoring-pulang-end', 'UIS_BATAM'],
        ] as [$date, $time, $type, $hash, $office]) {
            PresensiMesin::create([
                'pegawai_id' => $pegawaiFinger->id,
                'finger_id' => (string) $pegawaiFinger->id,
                'nama_pegawai' => $pegawaiFinger->nama,
                'tanggal_absensi' => $date,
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
            'tanggal' => '2026-11-10',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'T')->value('id'),
            'jam_datang' => '14:30:00',
            'keterangan' => 'Rapat di luar kantor',
            'kantor' => 'Kampus Utama',
        ]);

        PresensiMesin::create([
            'pegawai_id' => $pegawaiAlpha->id,
            'finger_id' => (string) $pegawaiAlpha->id,
            'nama_pegawai' => $pegawaiAlpha->nama,
            'tanggal_absensi' => '2026-11-26',
            'jam_absensi' => '08:00:00',
            'tipe_absensi' => 'Absensi Masuk',
            'kantor' => 'UIS_BATAM',
            'source_hash' => hash('sha256', 'outside-monitoring-period'),
        ]);

        $this->get(route('monitoring-presensi.index', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('Daftar Monitoring Presensi')
            ->assertSee('25 Oktober 2026')
            ->assertSee('25 November 2026')
            ->assertSee('name="month"', false)
            ->assertSee('name="year"', false)
            ->assertDontSee('name="tanggal"', false)
            ->assertSee('UIS_BATAM')
            ->assertSee('Kampus Utama')
            ->assertSee('monitoring-presensi-table');

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', ['year' => 2026, 'month' => 11, 'draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip)
            ->assertJsonPath('data.0.day_20261025_status_id', JenisKehadiran::where('kode', 'H')->value('id'))
            ->assertJsonPath('data.0.day_20261125_status_id', JenisKehadiran::where('kode', 'H')->value('id'))
            ->assertJsonPath('data.1.nip', $pegawaiManual->nip)
            ->assertJsonPath('data.1.day_20261110_status_id', JenisKehadiran::where('kode', 'T')->value('id'));

        $this->assertStringContainsString('08:12', $response->json('data.0.day_20261025'));
        $this->assertStringContainsString('Hadir', $response->json('data.0.day_20261025'));
        $this->assertStringContainsString('Alpha', $response->json('data.0.day_20261026'));
        $this->assertStringContainsString('Terlambat', $response->json('data.1.day_20261110'));
        $calendarColumns = array_filter(
            array_keys($response->json('data.0')),
            static fn (string $key): bool => preg_match('/^day_\d{8}$/', $key) === 1,
        );
        $this->assertCount(32, $calendarColumns);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'year' => 2026,
                'month' => 11,
                'unit_kerja_id' => $unitKerja->id,
                'status_id' => JenisKehadiran::where('kode', 'H')->value('id'),
                'draw' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'year' => 2026,
                'month' => 11,
                'lokasi' => 'UIS_BATAM',
                'draw' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'year' => 2026,
                'month' => 11,
                'status_id' => JenisKehadiran::where('kode', 'T')->value('id'),
                'lokasi' => 'Kampus Utama',
                'draw' => 4,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiManual->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', [
                'year' => 2026,
                'month' => 11,
                'status_id' => JenisKehadiran::where('kode', 'A')->value('id'),
                'draw' => 5,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-presensi.index', ['year' => 2026, 'month' => 12, 'draw' => 6]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.1.nip', $pegawaiAlpha->nip);
    }

    public function test_monitoring_rejects_an_invalid_month_filter(): void
    {
        $this->actingAsAdmin();

        $this->get(route('monitoring-presensi.index', ['year' => 2026, 'month' => 13]))
            ->assertSessionHasErrors('month');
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
