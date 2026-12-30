<?php

namespace Tests\Feature;

use App\Models\OtkPenempatan;
use App\Models\OtkSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtkPenempatanTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $user = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'superadmin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_otk_matrix_renders_in_hak_akses_plotting_tab(): void
    {
        $this->actingAsAdmin();

        $this->get(route('hak-akses.index', ['tab' => 'plotting']))
            ->assertOk()
            ->assertSee('NAMA-NAMA PENEMPATAN ORGANISASI DAN TATA KERJA (OTK)')
            ->assertSee('Tambah Pengguna OTK')
            ->assertSee('Upload SK OTK')
            ->assertSee('Sinkronkan Relasi')
            ->assertSee('Reset OTK')
            ->assertSee('JABATAN UIS');
    }

    public function test_otk_inline_update_drag_reorder_move_insert_delete_and_title_autosave(): void
    {
        $this->actingAsAdmin();
        $u1 = User::create([
            'name' => 'Rektor UIS',
            'username' => 'rektor',
            'email' => 'rektor@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $u2 = User::create([
            'name' => 'Wakil Rektor I',
            'username' => 'wr1',
            'email' => 'wr1@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $row1 = OtkPenempatan::create([
            'group_no' => 1,
            'unit_label' => 'PIMPINAN UNIVERSITAS IBNU SINA (UIS)',
            'jabatan_label' => 'Rektor',
            'user_id' => $u1->id,
            'urutan' => 1,
        ]);
        $row2 = OtkPenempatan::create([
            'group_no' => 1,
            'unit_label' => 'PIMPINAN UNIVERSITAS IBNU SINA (UIS)',
            'jabatan_label' => 'Wakil Rektor I',
            'user_id' => $u2->id,
            'urutan' => 2,
        ]);

        // Inline auto-save update jabatan
        $this->patchJson(route('hak-akses.otk.rows.update', $row2), [
            'jabatan_label' => 'Wakil Rektor I Bidang Akademik',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertSame('Wakil Rektor I Bidang Akademik', $row2->refresh()->jabatan_label);

        // Multi-row drag & drop reorder (memindahkan 2 baris sekaligus ke bagian lain)
        $row3 = OtkPenempatan::create([
            'group_no' => 1,
            'unit_label' => 'REKTORAT UIS',
            'koordinasi' => 'WAKIL REKTOR II',
            'unsur_pelaksana' => 'UPT TEKNIK INFORMASI DAN KOMUNIKASI',
            'jabatan_label' => 'Programmer',
            'urutan' => 3,
        ]);

        $this->postJson(route('hak-akses.otk.reorder'), [
            'ordered_ids' => [$row3->id, $row2->id, $row1->id],
            'moved_ids' => [$row2->id, $row1->id],
            'moved' => [
                'id' => $row2->id,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => '',
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UPT TEKNIK INFORMASI DAN KOMUNIKASI',
            ],
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(3, 'rows');
        $this->assertSame(1, $row3->refresh()->urutan);
        $this->assertSame(2, $row2->refresh()->urutan);
        $this->assertSame(3, $row1->refresh()->urutan);
        $this->assertSame('UPT TEKNIK INFORMASI DAN KOMUNIKASI', $row2->unsur_pelaksana);
        $this->assertSame('UPT TEKNIK INFORMASI DAN KOMUNIKASI', $row1->unsur_pelaksana);

        // Insert row after
        $this->postJson(route('hak-akses.otk.rows.store'), [
            'after_id' => $row2->id,
            'jabatan_label' => 'Sekretaris Senat',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertDatabaseHas('otk_penempatans', ['jabatan_label' => 'Sekretaris Senat']);

        // Update title
        $this->patchJson(route('hak-akses.otk.title.update'), [
            'judul' => 'PENEMPATAN OTK UIS',
            'subjudul' => 'TAHUN 2025 - 2030',
        ])
            ->assertOk()
            ->assertJsonPath('judul', 'PENEMPATAN OTK UIS');
        $this->assertSame('TAHUN 2025 - 2030', OtkSetting::current()->subjudul);

        // Delete row
        $this->deleteJson(route('hak-akses.otk.rows.destroy', $row1))
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertDatabaseMissing('otk_penempatans', ['id' => $row1->id]);
    }
}
