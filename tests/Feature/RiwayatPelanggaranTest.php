<?php

namespace Tests\Feature;

use App\Models\JenisPelanggaran;
use App\Models\Pegawai;
use App\Models\RiwayatPelanggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RiwayatPelanggaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_superadmin_can_create_violation_history_for_selected_employees(): void
    {
        Storage::fake('public');
        $jenisPelanggaran = $this->createJenisPelanggaran();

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
                ->get(route('riwayat-pelanggaran.create'))
                ->assertOk()
                ->assertSee('Cari Pegawai')
                ->assertSee('class="form-select select2', false)
                ->assertSee($pegawai->nama);

            $this->post(route('riwayat-pelanggaran.store'), [
                'pegawai_id' => $pegawai->id,
                'jenis_pelanggaran_id' => $jenisPelanggaran->id,
                'tanggal_pelanggaran' => '2026-11-30',
                'no_sk' => 'SK-001/2026',
                'tanggal_sk' => '2026-11-29',
                'keterangan' => 'Keterangan pelanggaran.',
                'file_pelanggaran' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
                ->assertRedirect(route('riwayat-pelanggaran.index'))
                ->assertSessionHas('success', 'Pelanggaran berhasil ditambahkan.');

            $riwayat = RiwayatPelanggaran::query()->where('pegawai_id', $pegawai->id)->sole();
            $this->assertSame($jenisPelanggaran->id, $riwayat->jenis_pelanggaran_id);
            $this->assertSame('2026-11-30', $riwayat->tanggal_pelanggaran->toDateString());
            $this->assertTrue($jenisPelanggaran->riwayatPelanggarans()->whereKey($riwayat->id)->exists());
            Storage::disk('public')->assertExists($riwayat->file_pelanggaran);
        }
    }

    public function test_admin_can_filter_violation_history_and_manage_attachment(): void
    {
        Storage::fake('public');
        $this->actingAsAdmin();
        $this->get(route('riwayat-pelanggaran.index'))
            ->assertOk()
            ->assertSee('Riwayat Pelanggaran')
            ->assertSee('Jabatan Akademik')
            ->assertSee('Tambah');

        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $jenisPelanggaran = $this->createJenisPelanggaran();
        $this->post(route('riwayat-pelanggaran.store'), [
            'pegawai_id' => $pegawai->id,
            'jenis_pelanggaran_id' => $jenisPelanggaran->id,
            'tanggal_pelanggaran' => '2026-11-30',
            'file_pelanggaran' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('riwayat-pelanggaran.index'));

        $riwayat = RiwayatPelanggaran::query()->sole();
        $savedFile = $riwayat->file_pelanggaran;
        $pegawaiLain = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $jenisPelanggaranLain = JenisPelanggaran::create([
            'kode' => 'PL2',
            'nama' => 'Jenis Pelanggaran Lain',
        ]);
        RiwayatPelanggaran::create([
            'pegawai_id' => $pegawaiLain->id,
            'jenis_pelanggaran_id' => $jenisPelanggaranLain->id,
            'tanggal_pelanggaran' => '2026-11-30',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('riwayat-pelanggaran.index', [
                'jenis_pelanggaran_id' => $jenisPelanggaran->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawai->nip)
            ->assertJsonPath('data.0.jenis_pelanggaran', $jenisPelanggaran->nama);

        $this->put(route('riwayat-pelanggaran.update', $riwayat), [
            'pegawai_id' => $pegawai->id,
            'jenis_pelanggaran_id' => $jenisPelanggaran->id,
            'tanggal_pelanggaran' => '2026-11-30',
        ])
            ->assertRedirect(route('riwayat-pelanggaran.index'))
            ->assertSessionHas('success', 'Pelanggaran berhasil diperbarui.');

        $this->assertDatabaseHas('riwayat_pelanggarans', [
            'id' => $riwayat->id,
            'file_pelanggaran' => $savedFile,
        ]);
        Storage::disk('public')->assertExists($savedFile);

        $this->put(route('riwayat-pelanggaran.update', $riwayat), [
            'pegawai_id' => $pegawai->id,
            'jenis_pelanggaran_id' => $jenisPelanggaran->id,
            'tanggal_pelanggaran' => '2026-11-30',
            'file_pelanggaran' => UploadedFile::fake()->create('dokumen-baru.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('riwayat-pelanggaran.index'));

        $replacedFile = $riwayat->refresh()->file_pelanggaran;
        $this->assertNotSame($savedFile, $replacedFile);
        Storage::disk('public')->assertMissing($savedFile);
        Storage::disk('public')->assertExists($replacedFile);

        $this->delete(route('riwayat-pelanggaran.destroy', $riwayat))
            ->assertRedirect(route('riwayat-pelanggaran.index'))
            ->assertSessionHas('success', 'Pelanggaran berhasil dihapus.');

        $this->assertDatabaseMissing('riwayat_pelanggarans', ['id' => $riwayat->id]);
        Storage::disk('public')->assertMissing($replacedFile);
    }

    public function test_create_requires_a_valid_employee_type_and_supported_attachment(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('riwayat-pelanggaran.store'), [
            'tanggal_pelanggaran' => '2026-11-30',
            'file_pelanggaran' => UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pegawai_id', 'jenis_pelanggaran_id', 'file_pelanggaran']);

        $this->assertDatabaseCount('riwayat_pelanggarans', 0);
    }

    public function test_user_without_employee_management_permission_cannot_access_violation_history(): void
    {
        $user = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->get(route('riwayat-pelanggaran.index'))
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

    private function createJenisPelanggaran(): JenisPelanggaran
    {
        return JenisPelanggaran::create([
            'kode' => 'PL1',
            'nama' => 'Pelanggaran Disiplin',
        ]);
    }
}
