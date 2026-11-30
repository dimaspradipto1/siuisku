<?php

namespace Tests\Feature;

use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Models\Permission;
use App\Models\PresensiHarian;
use App\Models\PresensiMesin;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\JenisKehadiranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputPresensiTest extends TestCase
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

    public function test_index_merges_attendance_logs_with_pegawai_and_shows_template_controls(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1027108604',
            'nama' => 'Pegawai Presensi',
        ]);
        Pegawai::create([
            'nip' => '1027108605',
            'nama' => 'Pegawai Tanpa Log',
        ]);
        PresensiMesin::create([
            'pegawai_id' => $pegawai->id,
            'finger_id' => (string) $pegawai->id,
            'nama_pegawai' => $pegawai->nama,
            'tanggal_absensi' => '2026-11-27',
            'jam_absensi' => '08:12:00',
            'verifikasi' => 'Sidik Jari',
            'tipe_absensi' => 'Absensi Masuk',
            'jabatan' => 'Staf',
            'kantor' => 'UIS_BATAM',
            'source_hash' => hash('sha256', 'input-presensi-log'),
        ]);
        PresensiMesin::create([
            'pegawai_id' => $pegawai->id,
            'finger_id' => (string) $pegawai->id,
            'nama_pegawai' => $pegawai->nama,
            'tanggal_absensi' => '2026-11-27',
            'jam_absensi' => '16:00:00',
            'verifikasi' => 'Wajah',
            'tipe_absensi' => 'Absensi Pulang',
            'jabatan' => 'Staf',
            'kantor' => 'UIS_BATAM',
            'source_hash' => hash('sha256', 'input-presensi-pulang'),
        ]);

        $hadirId = JenisKehadiran::where('kode', 'H')->value('id');
        $this->get(route('input-presensi.index', ['tanggal' => '2026-11-27']))
            ->assertOk()
            ->assertSee('Input Presensi')
            ->assertSee('input-presensi-template')
            ->assertSee('value="'.$hadirId.'" selected', false)
            ->assertSee('LaravelDataTables["input-presensi-table"]', false);

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('input-presensi.index', ['tanggal' => '2026-11-27', 'draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', '1027108604')
            ->assertJsonPath('data.0.jam_datang', '08:12')
            ->assertJsonPath('data.0.jam_pulang', '16:00')
            ->assertJsonPath('data.0.jabatan', 'Staf');

        $this->assertStringContainsString('Hadir', $response->json('data.0.status'));
        $this->assertStringContainsString('Sidik Jari', $response->json('data.0.verifikasi'));
        $this->assertStringContainsString('Wajah', $response->json('data.0.verifikasi'));
        $this->assertStringContainsString('Absensi Masuk', $response->json('data.0.tipe_absensi'));
        $this->assertStringContainsString('Absensi Pulang', $response->json('data.0.tipe_absensi'));

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('input-presensi.index', [
                'tanggal' => '2026-11-27',
                'status_id' => $hadirId,
                'draw' => 2,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', '1027108604');

        $belumDiinputId = JenisKehadiran::where('kode', 'B')->value('id');
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('input-presensi.index', [
                'tanggal' => '2026-11-27',
                'status_id' => $belumDiinputId,
                'draw' => 3,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('input-presensi.index', ['tanggal' => '2026-11-30', 'draw' => 4]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_can_create_update_and_delete_daily_attendance_with_optional_metadata(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1027108604',
            'nama' => 'Pegawai Presensi',
        ]);
        $hadir = JenisKehadiran::where('kode', 'H')->firstOrFail();
        $terlambat = JenisKehadiran::where('kode', 'T')->firstOrFail();

        $this->post(route('input-presensi.store'), [
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-11-27',
            'jenis_kehadiran_id' => $hadir->id,
        ])
            ->assertRedirect(route('input-presensi.index', ['tanggal' => '2026-11-27']))
            ->assertSessionHas('success', 'Input presensi berhasil ditambahkan.');

        $this->post(route('input-presensi.store'), [
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-11-27',
            'jenis_kehadiran_id' => $hadir->id,
        ])->assertSessionHasErrors('pegawai_id');
        $this->assertDatabaseCount('presensi_harians', 1);

        $presensiHarian = PresensiHarian::firstOrFail();
        $this->assertDatabaseHas('presensi_harians', [
            'id' => $presensiHarian->id,
            'pegawai_id' => $pegawai->id,
            'nip' => $pegawai->nip,
            'jenis_kehadiran_id' => $hadir->id,
            'verifikasi' => null,
            'tipe_absensi' => null,
            'jabatan' => null,
        ]);

        $this->put(route('input-presensi.update', $presensiHarian), [
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-11-27',
            'jenis_kehadiran_id' => $terlambat->id,
            'jam_datang' => '08:30',
            'jam_pulang' => '16:00',
            'verifikasi' => 'Card',
            'tipe_absensi' => 'Absensi Masuk',
            'jabatan' => 'Staf BKAK',
            'kantor' => 'UIS_BATAM',
        ])
            ->assertRedirect(route('input-presensi.index', ['tanggal' => '2026-11-27']))
            ->assertSessionHas('success', 'Input presensi berhasil diperbarui.');

        $this->assertDatabaseHas('presensi_harians', [
            'id' => $presensiHarian->id,
            'jenis_kehadiran_id' => $terlambat->id,
            'jam_datang' => '08:30:00',
            'jam_pulang' => '16:00:00',
            'verifikasi' => 'Card',
            'tipe_absensi' => 'Absensi Masuk',
            'jabatan' => 'Staf BKAK',
        ]);

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('input-presensi.index', ['tanggal' => '2026-11-27', 'draw' => 1]))
            ->assertOk()
            ->assertJsonPath('data.0.jam_datang', '08:30')
            ->assertJsonPath('data.0.jam_pulang', '16:00');
        $this->assertStringContainsString('Terlambat', $response->json('data.0.status'));

        $this->delete(route('input-presensi.destroy', $presensiHarian))
            ->assertRedirect(route('input-presensi.index', ['tanggal' => '2026-11-27']));

        $this->assertDatabaseMissing('presensi_harians', ['id' => $presensiHarian->id]);
    }

    public function test_template_download_returns_an_excel_workbook(): void
    {
        $this->actingAsAdmin();

        $this->get(route('input-presensi.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_view_only_users_cannot_add_daily_attendance(): void
    {
        $this->seed(JenisKehadiranSeeder::class);
        $role = Role::create([
            'kode' => 'kehadiran_viewer',
            'nama' => 'Kehadiran Viewer',
            'scope' => 'universitas',
        ]);
        $permission = Permission::create([
            'modul_kode' => 'simpeg',
            'menu' => 'Kehadiran',
            'kode' => 'kehadiran.view',
            'nama' => 'Lihat Kehadiran',
            'aksi' => 'view',
        ]);
        $role->permissions()->attach($permission);
        $user = User::create([
            'name' => 'Viewer',
            'username' => 'viewer',
            'email' => 'viewer@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'nip' => '1027108604',
            'nama' => 'Pegawai Presensi',
        ]);
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);

        $this->post(route('input-presensi.store'), [
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-11-27',
            'jenis_kehadiran_id' => JenisKehadiran::where('kode', 'H')->value('id'),
        ])->assertForbidden();

        $this->assertDatabaseCount('presensi_harians', 0);
    }
}
