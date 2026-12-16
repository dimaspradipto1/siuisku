<?php

namespace Tests\Feature;

use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\HakAksesSeeder;
use Database\Seeders\JabatanStrukturalSeeder;
use Database\Seeders\JenisJabatanStrukturalSeeder;
use Database\Seeders\Otk2024UserRoleSeeder;
use Database\Seeders\UnitKerjaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Otk2024SyncAndRoleHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_are_ordered_from_highest_to_lowest_hierarchy_level(): void
    {
        (new HakAksesSeeder)->run();

        // Ensure keuangan_bauk also exists for full 13-role check
        Role::firstOrCreate(['kode' => 'keuangan_bauk'], ['nama' => 'Keuangan', 'scope' => 'universitas']);

        $orderedKodes = Role::orderedByLevel()->pluck('kode')->all();

        $this->assertSame([
            'super_admin',
            'pimpinan_universitas',
            'pimpinan_fakultas',
            'kepala_lembaga',
            'kabid_sdm',
            'kepala_bidang',
            'pimpinan_prodi',
            'keuangan_bauk',
            'admin_kepegawaian',
            'operator_sdm',
            'staff_kepegawaian',
            'dosen',
            'staff',
        ], $orderedKodes);
    }

    public function test_otk_2024_seeder_syncs_roles_and_lpti_while_preserving_protected_accounts(): void
    {
        $modul = Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true]);

        (new UnitKerjaSeeder)->run();
        (new JenisJabatanStrukturalSeeder)->run();
        (new JabatanStrukturalSeeder)->run();
        (new HakAksesSeeder)->run();
        Role::firstOrCreate(['kode' => 'keuangan_bauk'], ['nama' => 'Keuangan', 'scope' => 'universitas']);

        // Verify LPTI naming (zero ICT)
        $lptiUnit = UnitKerja::where('kode', 'LPTI')->firstOrFail();
        $this->assertSame('Lembaga Pengembangan Teknologi Informasi (LPTI)', $lptiUnit->nama);
        $this->assertStringNotContainsString('ICT', $lptiUnit->nama);

        $klpti = JenisJabatanStruktural::where('kode', 'KLPTI')->firstOrFail();
        $this->assertSame('Kepala LPTI', $klpti->nama);

        // Create protected accounts + representative OTK users
        $superAdmin = User::create(['name' => 'Super Admin', 'username' => 'superadmin', 'email' => 'superadmin@uis.ac.id', 'roles' => 'super admin', 'password' => 'password']);
        $dimas = User::create(['name' => 'Dimas Pradipto, S.Kom., M.Kom', 'username' => 'dimas', 'email' => 'dimas@uis.ac.id', 'roles' => 'Programmer', 'password' => 'password']);
        $rusdi = User::create(['name' => 'Rusdiyanto, S.Kom', 'username' => 'rusdi', 'email' => 'rusdi@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);

        $staffRole = Role::where('kode', 'staff')->firstOrFail();
        $superRole = Role::where('kode', 'super_admin')->firstOrFail();
        UserRole::create(['user_id' => $superAdmin->id, 'modul_id' => $modul->id, 'role_id' => $superRole->id, 'unit_kerja_id' => $lptiUnit->id]);
        UserRole::create(['user_id' => $dimas->id, 'modul_id' => $modul->id, 'role_id' => $staffRole->id, 'unit_kerja_id' => $lptiUnit->id]);

        $rektor = User::create(['name' => 'Dr. Ir. Larisang', 'username' => 'larisang', 'email' => 'larisang@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $kaLpti = User::create(['name' => 'Dr. Muhammad Ropianto', 'username' => 'ropianto', 'email' => 'ropianto@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $kabidSdm = User::create(['name' => 'Nurmayunita', 'username' => 'nurmayunita', 'email' => 'nurmayunita@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $opSdm = User::create(['name' => 'Ishak', 'username' => 'ishak', 'email' => 'ishak@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $stKep = User::create(['name' => 'Rosalina', 'username' => 'rosalina', 'email' => 'rosalina@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $kabidKeu = User::create(['name' => 'Maisyita', 'username' => 'maisyita_risma', 'email' => 'maisyita.risma@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $dekanFeb = User::create(['name' => 'Dr. Sabri', 'username' => 'sabri', 'email' => 'sabri@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $otherStaff = User::create(['name' => 'Pegawai Umum', 'username' => 'umum', 'email' => 'umum@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);

        (new Otk2024UserRoleSeeder)->run();

        // Protected accounts MUST remain untouched
        $this->assertSame('super admin', $superAdmin->fresh()->roles);
        $this->assertSame(['super_admin'], $superAdmin->userRoles()->with('role')->get()->pluck('role.kode')->all());

        $this->assertSame('Programmer', $dimas->fresh()->roles);
        $this->assertSame(['staff'], $dimas->userRoles()->with('role')->get()->pluck('role.kode')->all());

        $this->assertSame('staff', $rusdi->fresh()->roles);
        $this->assertSame(0, $rusdi->userRoles()->count());

        // OTK accounts MUST match exact OTK 2024-2029 roles + staff
        $this->assertEqualsCanonicalizing(['pimpinan_universitas', 'staff'], $rektor->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertEqualsCanonicalizing(['kepala_lembaga', 'staff'], $kaLpti->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertSame('Kepala LPTI', $kaLpti->fresh()->roles);

        $this->assertEqualsCanonicalizing(['kabid_sdm', 'staff'], $kabidSdm->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertEqualsCanonicalizing(['operator_sdm', 'staff'], $opSdm->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertEqualsCanonicalizing(['staff_kepegawaian', 'staff'], $stKep->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertEqualsCanonicalizing(['keuangan_bauk', 'kepala_bidang', 'staff'], $kabidKeu->userRoles()->with('role')->get()->pluck('role.kode')->all());
        $this->assertEqualsCanonicalizing(['pimpinan_fakultas', 'staff'], $dekanFeb->userRoles()->with('role')->get()->pluck('role.kode')->all());

        // Other staff receive staff role automatically
        $this->assertSame(['staff'], $otherStaff->userRoles()->with('role')->get()->pluck('role.kode')->all());
    }
}
