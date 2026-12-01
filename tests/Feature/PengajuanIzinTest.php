<?php

namespace Tests\Feature;

use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\Permission;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanIzinTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_is_empty_and_shows_the_permission_request_menu_link(): void
    {
        $this->actingAsAdmin();

        $page = $this->get(route('pengajuan-izin.index'))
            ->assertOk()
            ->assertSee('Pengajuan Izin')
            ->assertSee('Jenis Izin')
            ->assertSee('Keterangan Izin')
            ->assertSee('pengajuan-izin-table');

        preg_match_all(
            '/<a\b[^>]*>\s*<span class="nav-dot"><\/span>Permohonan\s+Izin<\/a>/s',
            $page->getContent(),
            $menuLinks,
        );
        $this->assertSame(1, count($menuLinks[0]));

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-izin.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_employee_can_submit_permission_with_calendar_days(): void
    {
        [$user, $pegawai] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin(maximumDays: 3);

        $this->post(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
            ->assertSessionHas('success', 'Permohonan izin berhasil dikirim.');

        $pengajuan = PengajuanIzin::query()->sole();
        $this->assertSame($pegawai->id, $pengajuan->pegawai_id);
        $this->assertSame(3, $pengajuan->lama_izin);
        $this->assertFalse($pengajuan->potong_cuti);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'title' => 'Mengajukan Izin',
        ]);
    }

    public function test_admin_and_superadmin_can_create_permission_requests_for_selected_employees(): void
    {
        $jenisIzin = $this->createJenisIzin();

        foreach (['admin', 'superadmin'] as $role) {
            $pegawai = Pegawai::create([
                'nip' => $role === 'admin' ? '1000000002' : '1000000003',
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
                ->get(route('pengajuan-izin.index'))
                ->assertOk()
                ->assertSee('Tambah Baru')
                ->assertSee('name="pegawai_id"', false)
                ->assertSee($pegawai->nama);

            $this->postJson(route('pengajuan-izin.store'), [
                'jenis_izin_id' => $jenisIzin->id,
                'tanggal_mulai' => '2026-03-06',
                'tanggal_selesai' => '2026-03-08',
                'keterangan' => 'Keperluan keluarga',
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.pegawai_id.0',
                    'Pegawai wajib dipilih untuk permohonan yang dibuat administrator.',
                );

            $this->assertDatabaseMissing('pengajuan_izins', [
                'pegawai_id' => $pegawai->id,
            ]);

            $this->post(route('pengajuan-izin.store'), [
                'pegawai_id' => $pegawai->id,
                'jenis_izin_id' => $jenisIzin->id,
                'tanggal_mulai' => '2026-03-06',
                'tanggal_selesai' => '2026-03-08',
                'keterangan' => 'Keperluan keluarga',
            ])
                ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
                ->assertSessionHas('success', 'Permohonan izin berhasil dikirim.');

            $this->assertDatabaseHas('pengajuan_izins', [
                'pegawai_id' => $pegawai->id,
                'status' => PengajuanIzin::STATUS_DIAJUKAN,
            ]);
        }
    }

    public function test_employee_cannot_submit_a_permission_request_for_another_employee(): void
    {
        $this->actingAsEmployee();
        $pegawaiLain = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $jenisIzin = $this->createJenisIzin();

        $this->postJson(route('pengajuan-izin.store'), [
            'pegawai_id' => $pegawaiLain->id,
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pegawai_id')
            ->assertJsonPath(
                'errors.pegawai_id.0',
                'Anda tidak dapat mengajukan izin atas nama pegawai lain.',
            );

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_employee_cannot_exceed_the_izin_type_maximum_duration(): void
    {
        [$user] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin(maximumDays: 2);

        $this->postJson(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.tanggal_selesai.0', 'Durasi izin melebihi maksimal 2 hari untuk jenis izin ini.');

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_pending_izin_that_deducts_leave_reserves_annual_allowance(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin(maximumDays: 3, deductsLeave: true);
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 5);

        $this->post(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])->assertSessionHas('success');

        $this->postJson(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-09',
            'tanggal_selesai' => '2026-03-11',
            'keterangan' => 'Keperluan keluarga lain',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.tanggal_selesai.0', 'Jumlah hari izin melebihi sisa jatah cuti Tahunan yang tersedia.');

        $this->assertDatabaseCount('pengajuan_izins', 1);
        $this->assertDatabaseHas('pengajuan_izins', [
            'periode_cuti_id' => $periodeCuti->id,
            'potong_cuti' => true,
        ]);
    }

    public function test_izin_that_deducts_leave_requires_a_matching_period_and_allowance(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin(maximumDays: 3, deductsLeave: true);
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();

        $this->postJson(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.jenis_izin_id.0', 'Jatah cuti Tahunan untuk periode izin ini belum tersedia.');

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_deductible_izin_requires_a_period_that_contains_the_full_date_range(): void
    {
        $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin(maximumDays: 3, deductsLeave: true);
        $this->createJenisCuti();

        $this->postJson(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_mulai.0',
                'Tidak ditemukan satu Periode Cuti yang mencakup seluruh tanggal izin.',
            );

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_approved_deductible_izin_reduces_monitoring_balance_with_approved_cuti(): void
    {
        $validator = $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $jenisIzin = $this->createJenisIzin(maximumDays: 3, deductsLeave: true);
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);
        PengajuanCuti::factory()->create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-03',
            'lama_cuti' => 2,
            'status' => PengajuanCuti::STATUS_DISETUJUI,
        ]);
        $pengajuan = $this->createPengajuanIzin($pegawai, $jenisIzin, [
            'periode_cuti_id' => $periodeCuti->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'lama_izin' => 3,
            'potong_cuti' => true,
        ]);

        $this->post(route('pengajuan-izin.review'), [
            'action' => PengajuanIzin::STATUS_DISETUJUI,
            'selected_ids' => [$pengajuan->id],
        ])
            ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
            ->assertSessionHas('success', '1 permohonan izin berhasil diproses menjadi Disetujui.');

        $this->assertDatabaseHas('pengajuan_izins', [
            'id' => $pengajuan->id,
            'status' => PengajuanIzin::STATUS_DISETUJUI,
            'validated_by' => $validator->id,
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-sisa-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.cuti_dipakai', '5')
            ->assertJsonPath('data.0.sisa_cuti', '7');
    }

    public function test_employee_can_only_see_their_own_permission_requests(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin();
        $otherPegawai = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $this->createPengajuanIzin($pegawai, $jenisIzin);
        $this->createPengajuanIzin($otherPegawai, $jenisIzin, [
            'keterangan' => 'Catatan pegawai lain',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-izin.index', [
                'status' => '',
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawai->nip)
            ->assertJsonMissing(['nip' => $otherPegawai->nip]);
    }

    public function test_validator_can_filter_requests_by_unit_type_and_status(): void
    {
        $this->actingAsAdmin();
        $unitKerja = UnitKerja::create([
            'kode' => 'UNIT1',
            'nama' => 'Unit Satu',
        ]);
        $otherUnitKerja = UnitKerja::create([
            'kode' => 'UNIT2',
            'nama' => 'Unit Dua',
        ]);
        $jenisIzin = $this->createJenisIzin();
        $otherJenisIzin = JenisIzin::create([
            'kode' => 'IZ2',
            'nama' => 'Izin Lain',
        ]);
        $pegawai = Pegawai::create([
            'unit_kerja_id' => $unitKerja->id,
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $otherPegawai = Pegawai::create([
            'unit_kerja_id' => $otherUnitKerja->id,
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai',
        ]);
        $this->createPengajuanIzin($pegawai, $jenisIzin);
        $this->createPengajuanIzin($otherPegawai, $otherJenisIzin);
        $this->createPengajuanIzin($pegawai, $otherJenisIzin, [
            'status' => PengajuanIzin::STATUS_DISETUJUI,
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-izin.index', [
                'unit_kerja_id' => $unitKerja->id,
                'jenis_izin_id' => $jenisIzin->id,
                'status' => PengajuanIzin::STATUS_DIAJUKAN,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawai->nip)
            ->assertJsonPath('data.0.jenis_izin', $jenisIzin->nama);
    }

    public function test_datatable_escapes_user_provided_permission_description(): void
    {
        $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $jenisIzin = $this->createJenisIzin();
        $this->createPengajuanIzin($pegawai, $jenisIzin, [
            'keterangan' => '<img src=x onerror=alert(1)>',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-izin.index', [
                'status' => PengajuanIzin::STATUS_DIAJUKAN,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.keterangan', '&lt;img src=x onerror=alert(1)&gt;')
            ->assertJsonMissing(['keterangan' => '<img src=x onerror=alert(1)>']);
    }

    public function test_izin_request_cannot_overlap_an_active_cuti_request(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $jenisIzin = $this->createJenisIzin();
        PengajuanCuti::factory()->create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-06',
            'tanggal_selesai' => '2026-03-08',
            'lama_cuti' => 3,
            'status' => PengajuanCuti::STATUS_DIAJUKAN,
        ]);

        $this->postJson(route('pengajuan-izin.store'), [
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-08',
            'tanggal_selesai' => '2026-03-09',
            'keterangan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_mulai.0',
                'Tanggal izin bertumpang tindih dengan permohonan cuti atau izin aktif lainnya.',
            );

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_employee_can_cancel_their_own_pending_request(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $jenisIzin = $this->createJenisIzin();
        $pengajuan = $this->createPengajuanIzin($pegawai, $jenisIzin);

        $this->post(route('pengajuan-izin.cancel'), [
            'selected_ids' => [$pengajuan->id],
        ])
            ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
            ->assertSessionHas('success', '1 permohonan izin berhasil dibatalkan.');

        $this->assertDatabaseHas('pengajuan_izins', [
            'id' => $pengajuan->id,
            'status' => PengajuanIzin::STATUS_DIBATALKAN,
        ]);
    }

    public function test_employee_cannot_cancel_another_employees_request(): void
    {
        $this->actingAsEmployee();
        $otherPegawai = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $pengajuan = $this->createPengajuanIzin($otherPegawai, $this->createJenisIzin());

        $this->postJson(route('pengajuan-izin.cancel'), [
            'selected_ids' => [$pengajuan->id],
        ])->assertUnprocessable();

        $this->assertDatabaseHas('pengajuan_izins', [
            'id' => $pengajuan->id,
            'status' => PengajuanIzin::STATUS_DIAJUKAN,
        ]);
    }

    public function test_employee_cannot_review_permission_requests(): void
    {
        $this->actingAsEmployee();

        $this->post(route('pengajuan-izin.review'), [
            'action' => PengajuanIzin::STATUS_DISETUJUI,
            'selected_ids' => [1],
        ])->assertForbidden();

        $this->assertDatabaseCount('pengajuan_izins', 0);
    }

    public function test_validator_can_reject_a_pending_permission_request(): void
    {
        $validator = $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $pengajuan = $this->createPengajuanIzin($pegawai, $this->createJenisIzin());

        $this->post(route('pengajuan-izin.review'), [
            'action' => PengajuanIzin::STATUS_DITOLAK,
            'selected_ids' => [$pengajuan->id],
        ])
            ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
            ->assertSessionHas('success', '1 permohonan izin berhasil diproses menjadi Ditolak.');

        $this->assertDatabaseHas('pengajuan_izins', [
            'id' => $pengajuan->id,
            'status' => PengajuanIzin::STATUS_DITOLAK,
            'validated_by' => $validator->id,
        ]);
    }

    public function test_validator_can_cancel_a_pending_permission_request(): void
    {
        $validator = $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $pengajuan = $this->createPengajuanIzin($pegawai, $this->createJenisIzin());

        $this->post(route('pengajuan-izin.review'), [
            'action' => PengajuanIzin::STATUS_DIBATALKAN,
            'selected_ids' => [$pengajuan->id],
        ])
            ->assertRedirect(route('pengajuan-izin.index', ['status' => PengajuanIzin::STATUS_DIAJUKAN]))
            ->assertSessionHas('success', '1 permohonan izin berhasil diproses menjadi Dibatalkan.');

        $this->assertDatabaseHas('pengajuan_izins', [
            'id' => $pengajuan->id,
            'status' => PengajuanIzin::STATUS_DIBATALKAN,
            'validated_by' => $validator->id,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get(route('pengajuan-izin.index'))
            ->assertRedirect(route('login'));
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

    /**
     * @return array{0: User, 1: Pegawai}
     */
    private function actingAsEmployee(): array
    {
        $role = Role::create([
            'kode' => 'izin_applicant',
            'nama' => 'Pemohon Izin',
            'scope' => 'self',
        ]);
        $permissionIds = [];
        foreach (['cuti.view', 'cuti.create'] as $permissionCode) {
            $permission = Permission::create([
                'modul_kode' => 'simpeg',
                'menu' => 'Cuti & Izin',
                'kode' => $permissionCode,
                'nama' => $permissionCode,
                'aksi' => str($permissionCode)->after('.')->toString(),
            ]);
            $permissionIds[] = $permission->id;
        }
        $role->permissions()->sync($permissionIds);

        $user = User::create([
            'name' => 'Pemohon',
            'username' => 'pemohon',
            'email' => 'pemohon@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $user->id,
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);

        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);

        return [$user, $pegawai];
    }

    private function createJenisIzin(?int $maximumDays = null, bool $deductsLeave = false): JenisIzin
    {
        return JenisIzin::create([
            'kode' => 'IZN',
            'nama' => 'Izin Keluarga',
            'maksimal_hari' => $maximumDays,
            'potong_cuti' => $deductsLeave,
        ]);
    }

    private function createPeriodeCuti(): PeriodeCuti
    {
        return PeriodeCuti::create([
            'kode' => 'CT26',
            'nama' => 'Cuti Tahunan 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
    }

    private function createJenisCuti(): JenisCuti
    {
        return JenisCuti::create([
            'kode' => 'THN',
            'nama' => 'Tahunan',
            'standar_cuti' => 12,
            'is_system' => true,
        ]);
    }

    private function createJatah(
        Pegawai $pegawai,
        PeriodeCuti $periodeCuti,
        JenisCuti $jenisCuti,
        int $jumlah,
    ): JatahCuti {
        return JatahCuti::create([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'jumlah_cuti' => $jumlah,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPengajuanIzin(
        Pegawai $pegawai,
        JenisIzin $jenisIzin,
        array $attributes = [],
    ): PengajuanIzin {
        return PengajuanIzin::factory()->create(array_merge([
            'pegawai_id' => $pegawai->id,
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-02',
            'lama_izin' => 1,
            'keterangan' => 'Keperluan keluarga',
            'potong_cuti' => false,
            'status' => PengajuanIzin::STATUS_DIAJUKAN,
        ], $attributes));
    }
}
