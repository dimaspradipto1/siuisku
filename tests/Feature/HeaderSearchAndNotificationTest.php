<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderSearchAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_notifications_show_real_items_and_can_be_marked_read(): void
    {
        $admin = $this->createAdmin();

        ActivityLog::create([
            'user_id' => $admin->id,
            'category' => 'pegawai',
            'type' => 'success',
            'title' => 'Impor Pegawai Selesai',
            'description' => '119 pegawai berhasil diimpor.',
        ]);

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Pusat Notifikasi')
            ->assertSee('Impor Pegawai Selesai')
            ->assertSee('119 pegawai berhasil diimpor.')
            ->assertDontSee('Deploy Ready')
            ->assertDontSee('Mia sent feedback')
            ->assertDontSee('Payment received');

        $this->actingAs($admin)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'unread_count' => 0,
            ]);

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('0 belum dibaca');
    }

    public function test_global_search_page_and_suggest_return_menus_pegawai_and_unit_kerja(): void
    {
        $admin = $this->createAdmin();
        $unit = UnitKerja::create([
            'kode' => 'LPTI',
            'nama' => 'Lembaga Pengembangan Teknologi Informasi',
            'jenis' => 'lembaga',
            'urutan' => 1,
        ]);
        $pegawai = Pegawai::create([
            'nip' => '7770809507',
            'nama' => 'Larisang',
            'gelar_depan' => 'Assoc. Prof. Dr. Ir.',
            'gelar_belakang' => 'MT., IPU',
            'unit_kerja_id' => $unit->id,
        ]);

        $this->actingAs($admin)
            ->get(route('global-search.index', ['q' => 'Larisang']))
            ->assertOk()
            ->assertSee('Hasil Pencarian')
            ->assertSee('Larisang')
            ->assertSee(route('pegawai.show', $pegawai), false);

        $this->actingAs($admin)
            ->getJson(route('global-search.suggest', ['q' => 'Larisang']))
            ->assertOk()
            ->assertJsonPath('pegawais.0.title', 'Assoc. Prof. Dr. Ir. Larisang, MT., IPU')
            ->assertJsonPath('pegawais.0.url', route('pegawai.show', $pegawai));

        $this->actingAs($admin)
            ->getJson(route('global-search.suggest', ['q' => 'Pegawai']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Data Pegawai']);

        $this->actingAs($admin)
            ->getJson(route('global-search.suggest', ['q' => 'LPTI']))
            ->assertOk()
            ->assertJsonPath('unit_kerjas.0.title', 'Lembaga Pengembangan Teknologi Informasi');
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin UIS',
            'username' => 'admin',
            'email' => 'admin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
    }
}
