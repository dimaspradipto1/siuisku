<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PeriodeCuti;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodeCutiTest extends TestCase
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

    public function test_index_displays_an_empty_period_list_until_records_are_created(): void
    {
        $this->actingAsAdmin();

        $this->get(route('periode-cuti.index'))
            ->assertOk()
            ->assertSee('Periode Cuti')
            ->assertSee('periode-cuti-table');

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('periode-cuti.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_index_renders_period_columns_and_formatted_dates(): void
    {
        $this->actingAsAdmin();
        PeriodeCuti::factory()->create([
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('periode-cuti.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.kode', 'CT26')
            ->assertJsonPath('data.0.nama', 'Cuti Tahunan 2026')
            ->assertJsonPath('data.0.tanggal_mulai', '1 Jan 2026')
            ->assertJsonPath('data.0.tanggal_selesai', '31 Des 2026')
            ->assertJsonPath('data.0.DT_RowId', 1);
    }

    public function test_store_normalizes_the_period_code_and_records_the_activity(): void
    {
        $this->actingAsAdmin();

        $response = $this->post(route('periode-cuti.store'), [
            'kode' => ' ct26 ',
            'nama' => ' Cuti Tahunan 2026 ',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        $response->assertRedirect(route('periode-cuti.index'))
            ->assertSessionHas('success', 'Periode cuti berhasil ditambahkan.');

        $this->assertDatabaseHas('periode_cutis', [
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan 2026',
        ]);
        $periodeCuti = PeriodeCuti::where('kode', 'CT26')->firstOrFail();
        $this->assertSame('2026-01-01', $periodeCuti->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-31', $periodeCuti->tanggal_selesai->toDateString());
        $this->assertDatabaseHas('activity_logs', [
            'title' => 'Menambahkan Periode Cuti',
        ]);
    }

    public function test_store_rejects_a_duplicate_code_without_creating_a_second_period(): void
    {
        $this->actingAsAdmin();
        PeriodeCuti::factory()->create(['kode' => 'CT26']);

        $this->postJson(route('periode-cuti.store'), [
            'kode' => 'ct26',
            'nama' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.kode.0', 'Kode periode sudah terdaftar.');

        $this->assertDatabaseCount('periode_cutis', 1);
    }

    public function test_store_rejects_a_end_date_before_the_start_date(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('periode-cuti.store'), [
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan',
            'tanggal_mulai' => '2026-12-31',
            'tanggal_selesai' => '2026-01-01',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_selesai.0',
                'Tanggal selesai harus sama atau setelah tanggal mulai.',
            );

        $this->assertDatabaseCount('periode_cutis', 0);
    }

    public function test_update_and_delete_manage_a_period_and_record_activities(): void
    {
        $this->actingAsAdmin();
        $periodeCuti = PeriodeCuti::factory()->create([
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan',
        ]);

        $this->put(route('periode-cuti.update', $periodeCuti), [
            'kode' => 'ct26',
            'nama' => 'Cuti Tahunan 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ])
            ->assertRedirect(route('periode-cuti.index'))
            ->assertSessionHas('success', 'Periode cuti berhasil diperbarui.');

        $this->assertDatabaseHas('periode_cutis', [
            'id' => $periodeCuti->id,
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan 2026',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'title' => 'Memperbarui Periode Cuti',
        ]);

        $this->delete(route('periode-cuti.destroy', $periodeCuti))
            ->assertRedirect(route('periode-cuti.index'))
            ->assertSessionHas('success', 'Periode cuti (CT26 - Cuti Tahunan 2026) berhasil dihapus.');

        $this->assertDatabaseMissing('periode_cutis', ['id' => $periodeCuti->id]);
        $this->assertSame(1, ActivityLog::where('title', 'Menghapus Periode Cuti')->count());
    }

    public function test_index_forbids_users_without_cuti_view_permission(): void
    {
        $role = Role::create([
            'kode' => 'periode_cuti_viewer',
            'nama' => 'Periode Cuti Viewer',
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
            ->get(route('periode-cuti.index'))
            ->assertForbidden();
    }

    public function test_store_forbids_users_without_cuti_create_permission(): void
    {
        $role = Role::create([
            'kode' => 'periode_cuti_viewer',
            'nama' => 'Periode Cuti Viewer',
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
            ->post(route('periode-cuti.store'), [
                'kode' => 'CT26',
                'nama' => 'Cuti Tahunan 2026',
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-12-31',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('periode_cutis', 0);
    }

    public function test_index_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('periode-cuti.index'))
            ->assertRedirect(route('login'));
    }
}
