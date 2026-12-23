<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\User;
use App\Services\AcademicTitleFormatterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_title_formatter_follows_eyd_v_rules(): void
    {
        $fmt = new AcademicTitleFormatterService;

        $this->assertSame('S.E., M.M.', $fmt->formatGelarBelakang('SE., MM'));
        $this->assertSame('S.E., M.M.', $fmt->formatGelarBelakang('SE,MM'));
        $this->assertSame('S.T., M.T.', $fmt->formatGelarBelakang('ST.,MT'));
        $this->assertSame('S.K.M., M.K.K.K.', $fmt->formatGelarBelakang('SKM., M.KKK'));
        $this->assertSame('S.K.M., M.K.L.', $fmt->formatGelarBelakang('S.KM.,M.KL'));
        $this->assertSame('S.Kom., M.Si.', $fmt->formatGelarBelakang('S.Kom., M.SI'));
        $this->assertSame('S.E., M.Si., Ak.', $fmt->formatGelarBelakang('SE., M.Si., AK'));
        $this->assertSame('A.Md.Ak.', $fmt->formatGelarBelakang('Amd., Ak'));
        $this->assertSame('S.Tr.Kom.', $fmt->formatGelarBelakang('S.Tr. Kom'));
        $this->assertSame('S.T., M.Eng., Ph.D., IPM.', $fmt->formatGelarBelakang('ST., M.Eng., Ph.D., IPM'));

        $this->assertSame('Assoc. Prof. Dr. Ir.', $fmt->formatGelarDepan('Assoc. Prof. Dr. Ir.'));
        $this->assertSame('dr. Hj.', $fmt->formatGelarDepan('dr. Hj.'));
        $this->assertSame('Dr.', $fmt->formatGelarDepan('Dr'));

        $this->assertSame('Dr. Muhammad Ropianto, M.Kom.', $fmt->formatFullName('Dr. Muhammad Ropianto., M.Kom'));
        $this->assertSame('Amelia Rachmi Nasution, S.T., M.T.', $fmt->formatFullName('AMELIA RACHMI NASUTION, S.T., M.T.'));
        $this->assertSame('Abd. Razak Muhidin, S.Pd., M.Pd.I.', $fmt->formatFullName('ABD. RAZAK MUHIDIN, S.Pd., M.Pd.I'));
    }

    public function test_command_merges_all_duplicates_and_formats_titles(): void
    {
        $user = User::create([
            'name' => 'Dr. Muhammad Ropianto., M.Kom',
            'username' => 'ropianto_test',
            'email' => 'ropianto_test@uis.ac.id',
            'roles' => 'kepala_lembaga',
            'password' => 'password123',
        ]);

        // Duplicate pair: Amelia (1 with NUP, 1 without NUP)
        $amelia1 = Pegawai::create([
            'nip' => '5851777678230192',
            'nama' => 'AMELIA RACHMI NASUTION, S.T., M.T.',
            'gelar_belakang' => 'ST.,MT',
        ]);
        $amelia2 = Pegawai::create([
            'nip' => null,
            'nama' => 'Amelia Rachmi Nasution, ST.,MT',
        ]);

        PegawaiPayrollProfile::create(['pegawai_id' => $amelia1->id, 'jenjang_pendidikan' => 'S2']);
        PegawaiPayrollProfile::create(['pegawai_id' => $amelia2->id, 'jenjang_pendidikan' => 'S2']);

        $this->artisan('pegawai:remove-duplicate', [
            '--all' => true,
            '--format-titles' => true,
        ])->assertSuccessful();

        // Only 1 Amelia remains, with formatted name & title and preserved NUP
        $remaining = Pegawai::query()->sole();
        $this->assertSame($amelia1->id, $remaining->id);
        $this->assertSame('5851777678230192', $remaining->nip);
        $this->assertSame('Amelia Rachmi Nasution, S.T., M.T.', $remaining->nama);
        $this->assertSame('S.T., M.T.', $remaining->gelar_belakang);
        $this->assertSame(1, PegawaiPayrollProfile::count());

        // User name also formatted
        $this->assertSame('Dr. Muhammad Ropianto, M.Kom.', $user->refresh()->name);
    }

    public function test_sync_users_achieves_one_to_one_parity_with_default_password(): void
    {
        $this->seed(\Database\Seeders\HakAksesSeeder::class);

        // System account (should NOT get a Pegawai row)
        User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'superadmin@uis.ac.id',
            'roles' => 'super_admin',
            'password' => 'secret123',
        ]);

        // Unlinked User + unlinked Pegawai with slight spelling variance (should LINK)
        $uRahman = User::create([
            'name' => 'Rahman Syaputra, S.Sos., M.Si.',
            'username' => 'rahman',
            'email' => 'rahman@uis.ac.id',
            'roles' => 'staff',
            'password' => 'existingpass',
        ]);
        $pRahman = Pegawai::create([
            'nip' => '7771019688',
            'nama' => 'Rahman Syahputra',
        ]);

        // Unlinked Pegawai with no user yet (should CREATE user with password = 'password')
        $pBaru = Pegawai::create([
            'nip' => '7770812538',
            'nama' => 'Sudianto',
        ]);

        // Unlinked non-system User with no pegawai yet (should CREATE pegawai)
        $uDeza = User::create([
            'name' => 'Deza Zalia Permata Dewi, S.Pd.',
            'username' => 'deza_zalia',
            'email' => 'deza.zalia@uis.ac.id',
            'roles' => 'staff',
            'password' => 'existingpass',
        ]);

        $this->artisan('pegawai:remove-duplicate', ['--sync-users' => true])->assertSuccessful();

        // 1. Linked Rahman
        $this->assertSame($uRahman->id, $pRahman->refresh()->user_id);

        // 2. Created User for Sudianto with password 'password'
        $pBaru->refresh();
        $this->assertNotNull($pBaru->user_id);
        $createdUser = User::findOrFail($pBaru->user_id);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $createdUser->password));

        // 3. Created Pegawai for Deza
        $this->assertDatabaseHas('pegawais', ['user_id' => $uDeza->id]);

        // 4. Superadmin still has no Pegawai row; 0 unlinked pegawais remain
        $this->assertSame(0, Pegawai::whereNull('user_id')->count());
        $this->assertDatabaseMissing('pegawais', ['user_id' => User::where('username', 'superadmin')->value('id')]);
    }
}
