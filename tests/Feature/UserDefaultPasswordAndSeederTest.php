<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\PegawaiEmailUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserDefaultPasswordAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_user_without_password_defaults_to_password(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admintest',
            'email' => 'admintest@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password',
        ]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pegawai Baru Default',
                'username' => 'pegawaibaru',
                'email' => 'pegawaibaru@uis.ac.id',
                'roles' => 'staff',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'pegawaibaru@uis.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('password', $created->password));
    }

    public function test_pegawai_email_user_seeder_creates_110_accounts_with_default_password(): void
    {
        $pegawai = Pegawai::create([
            'nip' => '7770809507',
            'nama' => 'Larisang',
            'gelar_depan' => 'Assoc. Prof. Dr. Ir.',
        ]);

        $this->seed(PegawaiEmailUserSeeder::class);

        $this->assertDatabaseCount('users', 110);
        $larisang = User::query()->where('email', 'larisang@uis.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('password', $larisang->password));

        $pegawai->refresh();
        $this->assertSame($larisang->id, $pegawai->user_id);
        $this->assertSame('larisang@uis.ac.id', $pegawai->email_perguruan_tinggi);
    }
}
