<?php

namespace Tests\Feature;

use App\Models\GedungPresensi;
use App\Models\SettingKehadiran;
use App\Models\User;
use Database\Seeders\SettingKehadiranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingKehadiranTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_setting_kehadiran_index_and_update(): void
    {
        $this->seed(SettingKehadiranSeeder::class);
        $this->actingAsAdmin();

        $this->get(route('setting-kehadiran.index'))
            ->assertOk()
            ->assertSee('Setting Kehadiran')
            ->assertSee('Universitas Ibnu Sina')
            ->assertSee('1.1454969725440380');

        $this->put(route('setting-kehadiran.update'), [
            'berlaku_keterlambatan' => '1',
            'toleransi_terlambat' => 15,
            'berlaku_pulang_cepat' => '0',
            'toleransi_pulang_cepat' => 5,
            'wajib_foto' => '1',
            'wajib_rencana_kegiatan' => '1',
            'wajib_realisasi_kegiatan' => '0',
            'wajib_presensi_lokasi' => '1',
        ])->assertRedirect(route('setting-kehadiran.index'));

        $setting = SettingKehadiran::current();
        $this->assertTrue($setting->berlaku_keterlambatan);
        $this->assertSame(15, $setting->toleransi_terlambat);
        $this->assertFalse($setting->berlaku_pulang_cepat);
        $this->assertSame(5, $setting->toleransi_pulang_cepat);
        $this->assertTrue($setting->wajib_presensi_lokasi);
    }

    public function test_can_store_update_and_delete_gedung_presensi(): void
    {
        $this->seed(SettingKehadiranSeeder::class);
        $this->actingAsAdmin();

        // Store
        $this->post(route('setting-kehadiran.gedung.store'), [
            'nama_gedung' => 'Gedung Fakultas Sains dan Teknologi',
            'latitude' => '1.1456000000000000',
            'longitude' => '104.0159000000000000',
            'radius_presensi' => 150.00,
        ])->assertRedirect(route('setting-kehadiran.index'));

        $gedung = GedungPresensi::where('nama_gedung', 'Gedung Fakultas Sains dan Teknologi')->firstOrFail();

        // Update
        $this->put(route('setting-kehadiran.gedung.update', $gedung), [
            'nama_gedung' => 'Gedung FST UIS',
            'latitude' => '1.1456100000000000',
            'longitude' => '104.0159100000000000',
            'radius_presensi' => 250.50,
        ])->assertRedirect(route('setting-kehadiran.index'));

        $this->assertDatabaseHas('gedung_presensis', [
            'id' => $gedung->id,
            'nama_gedung' => 'Gedung FST UIS',
        ]);

        // Delete
        $this->delete(route('setting-kehadiran.gedung.destroy', $gedung))
            ->assertRedirect(route('setting-kehadiran.index'));

        $this->assertDatabaseMissing('gedung_presensis', ['id' => $gedung->id]);
    }
}
