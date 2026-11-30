<?php

namespace Tests\Feature;

use App\Models\JamKerja;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ShiftKerja;
use App\Models\User;
use Database\Seeders\JamKerjaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftKerjaTest extends TestCase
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

    public function test_shift_kerja_index_and_datatable_render(): void
    {
        $this->seed(JamKerjaSeeder::class);
        $this->actingAsAdmin();
        $jamKerja = JamKerja::where('nama', 'Sarpras')->firstOrFail();
        ShiftKerja::create([
            'nama' => 'Shift Operasional',
            'senin_jam_kerja_id' => $jamKerja->id,
        ]);

        $this->get(route('shift-kerja.index'))
            ->assertOk()
            ->assertSee('Daftar Shift Kerja')
            ->assertSee('btnBulkDeleteShiftKerja')
            ->assertSee('btnRefreshShiftKerja')
            ->assertSee('LaravelDataTables["shift-kerja-table"]', false);

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('shift-kerja.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.senin', '08:00 s/d 20:00')
            ->assertJsonPath('data.0.selasa', 'Libur');

        $this->assertStringContainsString('shift-kerja-select', $response->json('data.0.select'));
    }

    public function test_can_create_update_view_and_delete_shift_kerja(): void
    {
        $this->seed(JamKerjaSeeder::class);
        $this->actingAsAdmin();
        $sarpras = JamKerja::where('nama', 'Sarpras')->firstOrFail();
        $normal = JamKerja::where('nama', 'Jam Kerja Normal')->firstOrFail();

        $this->get(route('shift-kerja.create'))
            ->assertOk()
            ->assertSee('Hari yang jadwalnya dikosongkan dianggap sebagai hari libur.');

        $this->post(route('shift-kerja.store'), [
            'nama' => '  Shift Operasional  ',
            'senin_jam_kerja_id' => $sarpras->id,
            'selasa_jam_kerja_id' => $sarpras->id,
            'rabu_jam_kerja_id' => $sarpras->id,
            'kamis_jam_kerja_id' => $normal->id,
            'jumat_jam_kerja_id' => $normal->id,
            'sabtu_jam_kerja_id' => '',
            'minggu_jam_kerja_id' => '',
        ])->assertRedirect(route('shift-kerja.index'));

        $shiftKerja = ShiftKerja::where('nama', 'Shift Operasional')->firstOrFail();
        $this->assertDatabaseHas('shift_kerjas', [
            'id' => $shiftKerja->id,
            'nama' => 'Shift Operasional',
            'senin_jam_kerja_id' => $sarpras->id,
            'kamis_jam_kerja_id' => $normal->id,
            'sabtu_jam_kerja_id' => null,
        ]);

        $this->get(route('shift-kerja.show', $shiftKerja))
            ->assertOk()
            ->assertSee('08:00 s/d 20:00 (Sarpras)');

        $this->get(route('shift-kerja.edit', $shiftKerja))
            ->assertOk()
            ->assertSee('shiftKerjaForm');

        $this->put(route('shift-kerja.update', $shiftKerja), [
            'nama' => 'Shift Operasional UIS',
            'senin_jam_kerja_id' => '',
            'selasa_jam_kerja_id' => $sarpras->id,
            'rabu_jam_kerja_id' => $sarpras->id,
            'kamis_jam_kerja_id' => $normal->id,
            'jumat_jam_kerja_id' => $normal->id,
            'sabtu_jam_kerja_id' => '',
            'minggu_jam_kerja_id' => '',
        ])->assertRedirect(route('shift-kerja.index'));

        $this->assertDatabaseHas('shift_kerjas', [
            'id' => $shiftKerja->id,
            'nama' => 'Shift Operasional UIS',
            'senin_jam_kerja_id' => null,
            'selasa_jam_kerja_id' => $sarpras->id,
        ]);

        $this->delete(route('shift-kerja.destroy', $shiftKerja))
            ->assertRedirect(route('shift-kerja.index'));

        $this->assertDatabaseMissing('shift_kerjas', ['id' => $shiftKerja->id]);
    }

    public function test_can_bulk_delete_selected_shift_kerja(): void
    {
        $this->actingAsAdmin();
        $firstShift = ShiftKerja::create(['nama' => 'Shift Pagi']);
        $secondShift = ShiftKerja::create(['nama' => 'Shift Malam']);
        $unselectedShift = ShiftKerja::create(['nama' => 'Shift Akhir Pekan']);

        $this->post(route('shift-kerja.bulk-destroy'), [
            'ids' => [$firstShift->id, $secondShift->id],
        ])
            ->assertRedirect(route('shift-kerja.index'))
            ->assertSessionHas('success', '2 shift kerja berhasil dihapus.');

        $this->assertDatabaseMissing('shift_kerjas', ['id' => $firstShift->id]);
        $this->assertDatabaseMissing('shift_kerjas', ['id' => $secondShift->id]);
        $this->assertDatabaseHas('shift_kerjas', ['id' => $unselectedShift->id]);
    }

    public function test_bulk_delete_rejects_empty_or_unknown_shift_selection(): void
    {
        $this->actingAsAdmin();
        $shiftKerja = ShiftKerja::create(['nama' => 'Shift Pagi']);

        $this->from(route('shift-kerja.index'))
            ->post(route('shift-kerja.bulk-destroy'), ['ids' => []])
            ->assertRedirect(route('shift-kerja.index'))
            ->assertSessionHasErrors(['ids' => 'Pilih minimal satu shift kerja terlebih dahulu.']);

        $this->from(route('shift-kerja.index'))
            ->post(route('shift-kerja.bulk-destroy'), ['ids' => [999999]])
            ->assertRedirect(route('shift-kerja.index'))
            ->assertSessionHasErrors('ids.0');

        $this->assertDatabaseHas('shift_kerjas', ['id' => $shiftKerja->id]);
    }

    public function test_view_only_users_cannot_bulk_delete_shift_kerja(): void
    {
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
        $shiftKerja = ShiftKerja::create(['nama' => 'Shift Viewer']);
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);

        $this->post(route('shift-kerja.bulk-destroy'), [
            'ids' => [$shiftKerja->id],
        ])->assertForbidden();

        $this->assertDatabaseHas('shift_kerjas', ['id' => $shiftKerja->id]);
    }

    public function test_rejects_duplicate_shift_names_and_unknown_work_hours(): void
    {
        $this->seed(JamKerjaSeeder::class);
        $this->actingAsAdmin();
        ShiftKerja::create(['nama' => 'Shift Existing']);

        $this->from(route('shift-kerja.create'))
            ->post(route('shift-kerja.store'), [
                'nama' => 'Shift Existing',
                'senin_jam_kerja_id' => '',
            ])
            ->assertRedirect(route('shift-kerja.create'))
            ->assertSessionHasErrors(['nama' => 'Nama shift sudah digunakan.']);

        $this->from(route('shift-kerja.create'))
            ->post(route('shift-kerja.store'), [
                'nama' => 'Shift Invalid',
                'senin_jam_kerja_id' => 999999,
            ])
            ->assertRedirect(route('shift-kerja.create'))
            ->assertSessionHasErrors('senin_jam_kerja_id');

        $this->assertDatabaseCount('shift_kerjas', 1);
    }

    public function test_staff_cannot_manage_shift_kerja(): void
    {
        $user = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $this->actingAs($user);

        $this->get(route('shift-kerja.index'))->assertForbidden();
    }

    public function test_view_only_users_do_not_see_shift_edit_controls(): void
    {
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
        $shiftKerja = ShiftKerja::create(['nama' => 'Shift Viewer']);
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);

        $this->get(route('shift-kerja.index'))
            ->assertOk()
            ->assertDontSee('Tambah Shift Kerja');

        $this->get(route('shift-kerja.create'))->assertForbidden();

        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('shift-kerja.index', ['draw' => 1]))
            ->assertOk();

        $this->assertStringContainsString('title="Lihat"', $response->json('data.0.action'));
        $this->assertStringNotContainsString('title="Edit"', $response->json('data.0.action'));
        $this->assertStringNotContainsString('title="Hapus"', $response->json('data.0.action'));
        $this->assertSame('', $response->json('data.0.select'));

        $this->get(route('shift-kerja.show', $shiftKerja))
            ->assertOk()
            ->assertDontSee('Ubah');
    }

    public function test_cannot_delete_work_hours_used_by_a_shift(): void
    {
        $this->seed(JamKerjaSeeder::class);
        $this->actingAsAdmin();
        $jamKerja = JamKerja::where('nama', 'Sarpras')->firstOrFail();
        $shiftKerja = ShiftKerja::create([
            'nama' => 'Shift Operasional',
            'senin_jam_kerja_id' => $jamKerja->id,
        ]);

        $this->delete(route('jam-kerja.destroy', $jamKerja))
            ->assertRedirect(route('jam-kerja.index'))
            ->assertSessionHas('error', 'Jam kerja tidak dapat dihapus karena sedang digunakan pada shift kerja.');

        $this->assertDatabaseHas('jam_kerjas', ['id' => $jamKerja->id]);
        $this->assertDatabaseHas('shift_kerjas', [
            'id' => $shiftKerja->id,
            'senin_jam_kerja_id' => $jamKerja->id,
        ]);
    }
}
