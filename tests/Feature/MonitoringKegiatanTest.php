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

class MonitoringKegiatanTest extends TestCase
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

    public function test_monitoring_lists_only_attendance_records_and_applies_filters(): void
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
        $pegawaiFinger = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai Finger',
            'unit_kerja_id' => $unitKerja->id,
        ]);
        $pegawaiManual = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai Manual',
            'unit_kerja_id' => $otherUnit->id,
        ]);
        Pegawai::create([
            'nip' => '1000000003',
            'nama' => 'Citra Tanpa Presensi',
            'unit_kerja_id' => $unitKerja->id,
        ]);

        foreach ([
            ['08:12:00', 'Absensi Masuk', 'monitoring-kegiatan-masuk'],
            ['16:00:00', 'Absensi Pulang', 'monitoring-kegiatan-pulang'],
        ] as [$time, $type, $hash]) {
            PresensiMesin::create([
                'pegawai_id' => $pegawaiFinger->id,
                'finger_id' => (string) $pegawaiFinger->id,
                'nama_pegawai' => $pegawaiFinger->nama,
                'tanggal_absensi' => '2026-11-30',
                'jam_absensi' => $time,
                'verifikasi' => 'Sidik Jari',
                'tipe_absensi' => $type,
                'kantor' => 'UIS_BATAM',
                'source_hash' => hash('sha256', $hash),
            ]);
        }

        PresensiHarian::create([
            'pegawai_id' => $pegawaiFinger->id,
            'nip' => $pegawaiFinger->nip,
            'nama_pegawai' => $pegawaiFinger->nama,
            'tanggal' => '2026-11-30',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'T')->value('id'),
        ]);

        PresensiMesin::create([
            'finger_id' => '999999',
            'nama_pegawai' => 'Pegawai Belum Terhubung',
            'tanggal_absensi' => '2026-11-30',
            'jam_absensi' => '08:00:00',
            'tipe_absensi' => 'Absensi Masuk',
            'source_hash' => hash('sha256', 'monitoring-kegiatan-unmatched'),
        ]);

        PresensiHarian::create([
            'pegawai_id' => $pegawaiManual->id,
            'nip' => $pegawaiManual->nip,
            'nama_pegawai' => $pegawaiManual->nama,
            'tanggal' => '2026-11-30',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'T')->value('id'),
            'jam_datang' => '09:00:00',
            'jam_pulang' => '15:00:00',
            'keterangan' => 'Rapat koordinasi',
            'verifikasi' => 'Disetujui',
            'tipe_absensi' => 'Input Manual',
            'kantor' => 'Kampus Utama',
        ]);

        $page = $this->get(route('monitoring-kegiatan.index', ['tanggal' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Monitoring Kegiatan')
            ->assertSee('Rencana/realisasi pekerjaan, file, dan foto belum tersedia')
            ->assertSee('monitoring-kegiatan-table');

        $this->assertSame(
            1,
            substr_count($page->getContent(), '<span class="nav-text">Monitoring Kegiatan</span>'),
        );

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-kegiatan.index', [
                'tanggal' => '2026-11-30',
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.0.nip', $pegawaiFinger->nip)
            ->assertJsonPath('data.0.verifikasi', 'Sidik Jari')
            ->assertJsonPath('data.0.rencana_kegiatan', '-')
            ->assertJsonPath('data.0.realisasi_kegiatan', '-')
            ->assertJsonPath('data.0.file', '-')
            ->assertJsonPath('data.0.foto_masuk', '-')
            ->assertJsonPath('data.0.foto_keluar', '-')
            ->assertJsonPath('data.0.jam_keluar', '16:00')
            ->assertJsonPath('data.1.nip', $pegawaiManual->nip)
            ->assertJsonPath('data.1.verifikasi', 'Disetujui')
            ->assertJsonPath('data.1.jam_keluar', '15:00');

        $this->assertStringContainsString('08:12', $response->json('data.0.jam_masuk'));
        $this->assertStringContainsString('UIS_BATAM', $response->json('data.0.jam_masuk'));
        $this->assertStringContainsString('Terlambat', $response->json('data.0.status_kehadiran'));
        $this->assertStringContainsString('Terlambat', $response->json('data.1.status_kehadiran'));
        $this->assertStringContainsString('data-keterangan="Rapat koordinasi"', $response->json('data.1.action'));

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-kegiatan.index', [
                'tanggal' => '2026-11-30',
                'unit_kerja_id' => $otherUnit->id,
                'status_id' => JenisKehadiran::where('kode', 'T')->value('id'),
                'draw' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawaiManual->nip);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-kegiatan.index', ['tanggal' => '2026-12-01', 'draw' => 3]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_monitoring_rejects_an_invalid_date(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();

        $this->getJson(route('monitoring-kegiatan.index', ['tanggal' => '2026-02-30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal');
    }

    public function test_monitoring_forbids_users_without_attendance_view_permission(): void
    {
        $role = Role::create([
            'kode' => 'monitoring_kegiatan_viewer',
            'nama' => 'Monitoring Kegiatan Viewer',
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
            ->get(route('monitoring-kegiatan.index'))
            ->assertForbidden();
    }

    public function test_monitoring_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('monitoring-kegiatan.index'))
            ->assertRedirect(route('login'));
    }
}
