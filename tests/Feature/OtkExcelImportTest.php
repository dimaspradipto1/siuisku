<?php

namespace Tests\Feature;

use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\Permission;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OtkExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private function seedOtkContext(): array
    {
        $modul = Modul::firstOrCreate(['kode' => 'simpeg'], ['nama' => 'SIM Kepegawaian', 'is_active' => true, 'urutan' => 1]);
        $pHakAkses = Permission::firstOrCreate(['kode' => 'hak_akses.view'], ['modul_kode' => 'simpeg', 'menu' => 'Hak Akses', 'nama' => 'Lihat Hak Akses', 'aksi' => 'view']);

        $roleSuper = Role::firstOrCreate(['kode' => 'super_admin'], ['nama' => 'Super Admin', 'scope' => 'universitas']);
        $roleSuper->permissions()->syncWithoutDetaching([$pHakAkses->id]);

        $roleKabid = Role::firstOrCreate(['kode' => 'kepala_bidang'], ['nama' => 'Kepala Bidang', 'scope' => 'unit']);
        $roleLembaga = Role::firstOrCreate(['kode' => 'kepala_lembaga'], ['nama' => 'Kepala Lembaga / Biro', 'scope' => 'unit']);
        $roleStaff = Role::firstOrCreate(['kode' => 'staff'], ['nama' => 'Staff', 'scope' => 'self']);

        $superAdmin = User::create(['name' => 'Super Admin', 'username' => 'superadmin', 'email' => 'sa@uis.ac.id', 'roles' => 'super_admin', 'password' => 'password']);
        UserRole::create(['user_id' => $superAdmin->id, 'role_id' => $roleSuper->id, 'modul_id' => $modul->id]);

        $dimas = User::create(['name' => 'Dimas Pradipto', 'username' => 'dimas', 'email' => 'dimas@uis.ac.id', 'roles' => 'super_admin', 'password' => 'password']);
        UserRole::create(['user_id' => $dimas->id, 'role_id' => $roleSuper->id, 'modul_id' => $modul->id]);

        $pejabatA = User::create(['name' => 'Dr. Andi Khairunnisa', 'username' => 'andi_k', 'email' => 'andi@uis.ac.id', 'roles' => 'staff', 'password' => 'password']);
        $pegawaiA = Pegawai::create(['user_id' => $pejabatA->id, 'nip' => '7770001', 'nama' => 'Andi Khairunnisa']);

        $pejabatLama = User::create(['name' => 'Pejabat Lama', 'username' => 'pejabatlama', 'email' => 'lama@uis.ac.id', 'roles' => 'kepala_lembaga', 'password' => 'password']);
        UserRole::create(['user_id' => $pejabatLama->id, 'role_id' => $roleLembaga->id, 'modul_id' => $modul->id]);
        UserRole::create(['user_id' => $pejabatLama->id, 'role_id' => $roleStaff->id, 'modul_id' => $modul->id]);

        return compact('superAdmin', 'dimas', 'pejabatA', 'pegawaiA', 'pejabatLama', 'roleKabid', 'roleLembaga', 'roleStaff', 'roleSuper');
    }

    public function test_otk_template_download_and_merge_and_full_sync_import(): void
    {
        ['superAdmin' => $superAdmin, 'dimas' => $dimas, 'pejabatA' => $pejabatA, 'pegawaiA' => $pegawaiA, 'pejabatLama' => $pejabatLama, 'roleKabid' => $roleKabid, 'roleLembaga' => $roleLembaga, 'roleStaff' => $roleStaff, 'roleSuper' => $roleSuper] = $this->seedOtkContext();

        // 1. Hak Akses page shows Import OTK (Excel) tab & template downloads cleanly
        $this->actingAs($superAdmin)
            ->get(route('hak-akses.index', ['tab' => 'import-otk']))
            ->assertOk()
            ->assertSee('Import OTK (Excel)');

        $this->actingAs($superAdmin)
            ->get(route('hak-akses.otk.template'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=template-import-otk.xlsx');

        // 2. Import XLSX in merge mode: creates new Unit & Jabatan, assigns multi-role, syncs Pegawai
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['Username / NUP / Nama Pegawai', 'Unit Kerja (OTK)', 'Jabatan Struktural (OTK)', 'Role Hak Akses', 'Modul'],
            ['7770001', 'Biro Transformasi Digital', 'Kabid. Infrastruktur Digital', 'Staff, Kepala Bidang', 'SIMPEG'],
        ]);
        $tmpPath = tempnam(sys_get_temp_dir(), 'otk_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $xlsxFile = new UploadedFile($tmpPath, 'otk-baru.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($superAdmin)
            ->post(route('hak-akses.otk.import'), [
                'file' => $xlsxFile,
                'mode' => 'merge',
            ])
            ->assertRedirect(route('hak-akses.index', ['tab' => 'plotting']))
            ->assertSessionHas('success');

        @unlink($tmpPath);

        $newUnit = UnitKerja::where('nama', 'Biro Transformasi Digital')->firstOrFail();
        $newJabatan = JenisJabatanStruktural::where('nama', 'Kabid. Infrastruktur Digital')->firstOrFail();

        $this->assertTrue(UserRole::where('user_id', $pejabatA->id)->where('role_id', $roleKabid->id)->where('unit_kerja_id', $newUnit->id)->where('jenis_jabatan_struktural_id', $newJabatan->id)->exists());
        $this->assertTrue(UserRole::where('user_id', $pejabatA->id)->where('role_id', $roleStaff->id)->exists());
        $this->assertSame($newUnit->id, $pegawaiA->fresh()->unit_kerja_id);
        // Merge mode preserves pejabatLama's existing structural role
        $this->assertTrue(UserRole::where('user_id', $pejabatLama->id)->where('role_id', $roleLembaga->id)->exists());

        // 3. Full sync via CSV: clears pejabatLama's old structural role, keeps staff & protected dimas/superadmin!
        $csv = "Username / NUP / Nama Pegawai,Unit Kerja (OTK),Jabatan Struktural (OTK),Role Hak Akses,Modul\n"
            ."andi_k,Biro Transformasi Digital,Kepala Biro Transformasi Digital,Staff; Kepala Lembaga / Biro,SIMPEG\n";
        $csvFile = UploadedFile::fake()->createWithContent('otk-full.csv', $csv);

        $this->actingAs($superAdmin)
            ->post(route('hak-akses.otk.import'), [
                'file' => $csvFile,
                'mode' => 'full_sync',
            ])
            ->assertRedirect(route('hak-akses.index', ['tab' => 'plotting']))
            ->assertSessionHas('success');

        // Pejabat Lama lost old structural role, still has Staff
        $this->assertFalse(UserRole::where('user_id', $pejabatLama->id)->where('role_id', $roleLembaga->id)->exists());
        $this->assertTrue(UserRole::where('user_id', $pejabatLama->id)->where('role_id', $roleStaff->id)->exists());
        // Protected accounts untouched
        $this->assertTrue(UserRole::where('user_id', $dimas->id)->where('role_id', $roleSuper->id)->exists());
        $this->assertTrue(UserRole::where('user_id', $superAdmin->id)->where('role_id', $roleSuper->id)->exists());
    }
}
