<?php

namespace Tests\Feature;

use App\Models\JenisPenghargaan;
use App\Models\Pegawai;
use App\Models\RiwayatPenghargaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RiwayatPenghargaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_superadmin_can_create_awards_for_selected_employees(): void
    {
        Storage::fake('public');
        $jenisPenghargaan = $this->createJenisPenghargaan();

        foreach (['admin', 'superadmin'] as $role) {
            $pegawai = Pegawai::create([
                'nip' => $role === 'admin' ? '1000000001' : '1000000002',
                'nama' => $role === 'admin' ? 'Pegawai Admin' : 'Pegawai Superadmin',
            ]);
            $user = User::create([
                'name' => ucfirst($role),
                'username' => $role,
                'email' => "{$role}@uis.ac.id",
                'roles' => $role,
                'password' => 'password123',
            ]);

            $this->actingAs($user)
                ->get(route('riwayat-penghargaan.create'))
                ->assertOk()
                ->assertSee('Cari Pegawai')
                ->assertSee('class="form-select select2', false)
                ->assertSee($pegawai->nama);

            $this->post(route('riwayat-penghargaan.store'), [
                'pegawai_id' => $pegawai->id,
                'jenis_penghargaan_id' => $jenisPenghargaan->id,
                'tanggal_penghargaan' => '2026-11-30',
                'nama_penghargaan' => 'Penghargaan Pegawai Berprestasi',
                'no_sk' => 'SK-001/2026',
                'tanggal_sk' => '2026-11-29',
                'keterangan' => 'Penghargaan atas kinerja.',
                'file_penghargaan' => UploadedFile::fake()->create('piagam.pdf', 100, 'application/pdf'),
            ])
                ->assertRedirect(route('riwayat-penghargaan.index'))
                ->assertSessionHas('success', 'Penghargaan berhasil ditambahkan.');

            $riwayat = RiwayatPenghargaan::query()->where('pegawai_id', $pegawai->id)->sole();
            $this->assertSame($jenisPenghargaan->id, $riwayat->jenis_penghargaan_id);
            $this->assertSame('2026-11-30', $riwayat->tanggal_penghargaan->toDateString());
            $this->assertTrue($jenisPenghargaan->riwayatPenghargaans()->whereKey($riwayat->id)->exists());
            Storage::disk('public')->assertExists($riwayat->file_penghargaan);
        }
    }

    public function test_admin_can_filter_award_history_and_edit_without_replacing_attachment(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();
        $this->get(route('riwayat-penghargaan.index'))
            ->assertOk()
            ->assertSee('Riwayat Penghargaan')
            ->assertSee('Jabatan Akademik')
            ->assertSee('Tambah');

        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $jenisPenghargaan = $this->createJenisPenghargaan();
        $file = UploadedFile::fake()->create('piagam.pdf', 100, 'application/pdf');
        $this->post(route('riwayat-penghargaan.store'), [
            'pegawai_id' => $pegawai->id,
            'jenis_penghargaan_id' => $jenisPenghargaan->id,
            'tanggal_penghargaan' => '2026-11-30',
            'nama_penghargaan' => 'Penghargaan Awal',
            'file_penghargaan' => $file,
        ])->assertRedirect(route('riwayat-penghargaan.index'));

        $riwayat = RiwayatPenghargaan::query()->sole();
        $savedFile = $riwayat->file_penghargaan;
        $pegawaiLain = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $jenisPenghargaanLain = JenisPenghargaan::create([
            'kode' => 'PH2',
            'nama' => 'Penghargaan Lain',
        ]);
        RiwayatPenghargaan::create([
            'pegawai_id' => $pegawaiLain->id,
            'jenis_penghargaan_id' => $jenisPenghargaanLain->id,
            'tanggal_penghargaan' => '2026-11-30',
            'nama_penghargaan' => 'Penghargaan Pegawai Lain',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('riwayat-penghargaan.index', [
                'jenis_penghargaan_id' => $jenisPenghargaan->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawai->nip)
            ->assertJsonPath('data.0.nama_penghargaan', 'Penghargaan Awal');

        $this->put(route('riwayat-penghargaan.update', $riwayat), [
            'pegawai_id' => $pegawai->id,
            'jenis_penghargaan_id' => $jenisPenghargaan->id,
            'tanggal_penghargaan' => '2026-11-30',
            'nama_penghargaan' => 'Penghargaan Diperbarui',
        ])
            ->assertRedirect(route('riwayat-penghargaan.index'))
            ->assertSessionHas('success', 'Penghargaan berhasil diperbarui.');

        $this->assertDatabaseHas('riwayat_penghargaans', [
            'id' => $riwayat->id,
            'nama_penghargaan' => 'Penghargaan Diperbarui',
            'file_penghargaan' => $savedFile,
        ]);
        Storage::disk('public')->assertExists($savedFile);

        $this->put(route('riwayat-penghargaan.update', $riwayat), [
            'pegawai_id' => $pegawai->id,
            'jenis_penghargaan_id' => $jenisPenghargaan->id,
            'tanggal_penghargaan' => '2026-11-30',
            'nama_penghargaan' => 'Penghargaan Diperbarui',
            'file_penghargaan' => UploadedFile::fake()->create('piagam-baru.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('riwayat-penghargaan.index'));

        $replacedFile = $riwayat->refresh()->file_penghargaan;
        $this->assertNotSame($savedFile, $replacedFile);
        Storage::disk('public')->assertMissing($savedFile);
        Storage::disk('public')->assertExists($replacedFile);

        $this->delete(route('riwayat-penghargaan.destroy', $riwayat))
            ->assertRedirect(route('riwayat-penghargaan.index'))
            ->assertSessionHas('success', 'Penghargaan berhasil dihapus.');

        $this->assertDatabaseMissing('riwayat_penghargaans', ['id' => $riwayat->id]);
        Storage::disk('public')->assertMissing($replacedFile);
    }

    public function test_create_requires_a_valid_employee_and_supported_attachment(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('riwayat-penghargaan.store'), [
            'tanggal_penghargaan' => '2026-11-30',
            'nama_penghargaan' => 'Penghargaan Pegawai Berprestasi',
            'file_penghargaan' => UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pegawai_id', 'file_penghargaan']);

        $this->assertDatabaseCount('riwayat_penghargaans', 0);
    }

    public function test_user_without_employee_management_permission_cannot_access_award_history(): void
    {
        $user = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->get(route('riwayat-penghargaan.index'))
            ->assertForbidden();
    }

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

    private function createJenisPenghargaan(): JenisPenghargaan
    {
        return JenisPenghargaan::create([
            'kode' => 'PH1',
            'nama' => 'Satyalancana Karya Satya',
        ]);
    }
}
