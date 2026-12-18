<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanCutiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_is_empty_and_shows_only_one_leave_request_menu_link(): void
    {
        $this->actingAsAdmin();

        $page = $this->get(route('pengajuan-cuti.index'))
            ->assertOk()
            ->assertSee('Validasi Pengajuan Cuti')
            ->assertSee('Daftar Pengajuan Cuti')
            ->assertSee('pengajuan-cuti-table');

        preg_match_all(
            '/<a\b[^>]*>\s*<span class="nav-dot"><\/span>Permohonan\s+Cuti<\/a>/s',
            $page->getContent(),
            $menuLinks,
        );
        $this->assertSame(1, count($menuLinks[0]));

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-cuti.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0)
            ->assertJsonPath('data', []);
    }

    public function test_employee_can_submit_a_request_with_weekdays_and_registered_holidays_counted(): void
    {
        [$user, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);
        HariLibur::create([
            'nama' => 'Hari Libur',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => null,
        ]);

        $this->post(route('pengajuan-cuti.store'), [
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2026-12-11',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertRedirect(route('pengajuan-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'status' => PengajuanCuti::STATUS_DIAJUKAN,
            ]))
            ->assertSessionHas('success', 'Pengajuan cuti berhasil dikirim.');

        $pengajuan = PengajuanCuti::query()->sole();
        $this->assertSame($pegawai->id, $pengajuan->pegawai_id);
        $this->assertSame(4, $pengajuan->lama_cuti);
        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pengajuan->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'title' => 'Mengajukan Cuti',
        ]);
    }

    public function test_admin_and_superadmin_can_create_leave_requests_for_selected_employees(): void
    {
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();

        foreach (['admin', 'superadmin'] as $role) {
            $pegawai = Pegawai::create([
                'nip' => $role === 'admin' ? '1000000002' : '1000000003',
                'nama' => $role === 'admin' ? 'Pegawai Admin' : 'Pegawai Superadmin',
            ]);
            $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);

            $user = User::create([
                'name' => ucfirst($role),
                'username' => $role,
                'email' => "{$role}@uis.ac.id",
                'roles' => $role,
                'password' => 'password123',
            ]);

            $this->actingAs($user)
                ->get(route('pengajuan-cuti.index'))
                ->assertOk()
                ->assertSee('Tambah Baru')
                ->assertSee('name="pegawai_id"', false)
                ->assertSee($pegawai->nama);

            $this->postJson(route('pengajuan-cuti.store'), [
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-03-02',
                'tanggal_selesai' => '2026-03-03',
                'keperluan' => 'Keperluan keluarga',
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.pegawai_id.0',
                    'Pegawai wajib dipilih untuk pengajuan yang dibuat administrator.',
                );

            $this->assertDatabaseMissing('pengajuan_cutis', [
                'pegawai_id' => $pegawai->id,
            ]);

            $this->post(route('pengajuan-cuti.store'), [
                'pegawai_id' => $pegawai->id,
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-03-02',
                'tanggal_selesai' => '2026-03-03',
                'keperluan' => 'Keperluan keluarga',
            ])
                ->assertRedirect(route('pengajuan-cuti.index', [
                    'periode_cuti_id' => $periodeCuti->id,
                    'status' => PengajuanCuti::STATUS_DIAJUKAN,
                ]))
                ->assertSessionHas('success', 'Pengajuan cuti berhasil dikirim.');

            $this->assertDatabaseHas('pengajuan_cutis', [
                'pegawai_id' => $pegawai->id,
                'status' => PengajuanCuti::STATUS_DIAJUKAN,
            ]);
        }
    }

    public function test_employee_cannot_submit_a_leave_request_for_another_employee(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $pegawaiLain = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();

        $this->postJson(route('pengajuan-cuti.store'), [
            'pegawai_id' => $pegawaiLain->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-03',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pegawai_id')
            ->assertJsonPath(
                'errors.pegawai_id.0',
                'Anda tidak dapat mengajukan cuti atas nama pegawai lain.',
            );

        $this->assertDatabaseCount('pengajuan_cutis', 0);
    }

    public function test_employee_cannot_request_dates_outside_the_selected_period(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);

        $this->postJson(route('pengajuan-cuti.store'), [
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2027-01-04',
            'tanggal_selesai' => '2027-01-05',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_mulai.0',
                'Tanggal cuti harus berada di dalam periode cuti yang dipilih.',
            );

        $this->assertDatabaseCount('pengajuan_cutis', 0);
    }

    public function test_employee_cannot_overbook_allowance_reserved_by_pending_requests(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 5);
        $this->createPengajuan($pegawai, $periodeCuti, $jenisCuti, [
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-04',
            'lama_cuti' => 3,
        ]);

        $this->postJson(route('pengajuan-cuti.store'), [
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-09',
            'tanggal_selesai' => '2026-03-11',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_selesai.0',
                'Jumlah hari pengajuan melebihi sisa jatah cuti yang tersedia.',
            );

        $this->assertDatabaseCount('pengajuan_cutis', 1);
    }

    public function test_employee_cannot_submit_overlapping_active_leave_requests(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);
        $this->createPengajuan($pegawai, $periodeCuti, $jenisCuti, [
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-04',
            'lama_cuti' => 3,
        ]);

        $this->postJson(route('pengajuan-cuti.store'), [
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-04',
            'tanggal_selesai' => '2026-03-06',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_mulai.0',
                'Tanggal pengajuan bertumpang tindih dengan permohonan cuti atau izin aktif lainnya.',
            );

        $this->assertDatabaseCount('pengajuan_cutis', 1);
    }

    public function test_employee_cannot_submit_cuti_overlapping_an_active_izin_request(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $jenisIzin = JenisIzin::create([
            'kode' => 'IZN',
            'nama' => 'Izin Keluarga',
            'potong_cuti' => false,
        ]);
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);
        PengajuanIzin::factory()->create([
            'pegawai_id' => $pegawai->id,
            'jenis_izin_id' => $jenisIzin->id,
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-04',
            'lama_izin' => 3,
            'status' => PengajuanIzin::STATUS_DIAJUKAN,
        ]);

        $this->postJson(route('pengajuan-cuti.store'), [
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-04',
            'tanggal_selesai' => '2026-03-06',
            'keperluan' => 'Keperluan keluarga',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tanggal_mulai.0',
                'Tanggal pengajuan bertumpang tindih dengan permohonan cuti atau izin aktif lainnya.',
            );

        $this->assertDatabaseCount('pengajuan_cutis', 0);
    }

    public function test_employee_can_only_see_their_own_leave_requests(): void
    {
        [, $pegawai] = $this->actingAsEmployee();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $otherPegawai = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pegawai Lain',
        ]);
        $this->createPengajuan($pegawai, $periodeCuti, $jenisCuti);
        $this->createPengajuan($otherPegawai, $periodeCuti, $jenisCuti, [
            'keperluan' => 'Permohonan pribadi lain',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('pengajuan-cuti.index', [
                'status' => '',
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nip', $pegawai->nip)
            ->assertJsonMissing(['nip' => $otherPegawai->nip]);
    }

    public function test_approver_can_approve_a_request_and_monitoring_uses_approved_days(): void
    {
        $validator = $this->actingAsAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($pegawai, $periodeCuti, $jenisCuti, 12);
        $pengajuan = $this->createPengajuan($pegawai, $periodeCuti, $jenisCuti, [
            'tanggal_mulai' => '2026-04-06',
            'tanggal_selesai' => '2026-04-07',
            'lama_cuti' => 2,
        ]);

        $this->post(route('pengajuan-cuti.review'), [
            'action' => PengajuanCuti::STATUS_DISETUJUI,
            'selected_ids' => [$pengajuan->id],
            'periode_cuti_id' => $periodeCuti->id,
            'status_filter' => PengajuanCuti::STATUS_DIAJUKAN,
        ])
            ->assertRedirect(route('pengajuan-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'status' => PengajuanCuti::STATUS_DIAJUKAN,
            ]))
            ->assertSessionHas('success', '1 pengajuan cuti berhasil diproses menjadi Disetujui.');

        $this->assertDatabaseHas('pengajuan_cutis', [
            'id' => $pengajuan->id,
            'status' => PengajuanCuti::STATUS_DISETUJUI,
            'validated_by' => $validator->id,
        ]);
        $this->assertNotNull($pengajuan->refresh()->validated_at);
        $this->assertDatabaseHas('activity_logs', [
            'title' => 'Menyetujui Pengajuan Cuti',
        ]);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('monitoring-sisa-cuti.index', [
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'draw' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('data.0.cuti_dipakai', '2')
            ->assertJsonPath('data.0.sisa_cuti', '10');
    }

    public function test_approver_can_reject_and_cancel_pending_requests(): void
    {
        $this->actingAsAdmin();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $pegawaiPertama = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $pegawaiKedua = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai',
        ]);
        $ditolak = $this->createPengajuan($pegawaiPertama, $periodeCuti, $jenisCuti);
        $dibatalkan = $this->createPengajuan($pegawaiKedua, $periodeCuti, $jenisCuti);

        $this->post(route('pengajuan-cuti.review'), [
            'action' => PengajuanCuti::STATUS_DITOLAK,
            'selected_ids' => [$ditolak->id],
        ])->assertSessionHas('success', '1 pengajuan cuti berhasil diproses menjadi Ditolak.');

        $this->post(route('pengajuan-cuti.review'), [
            'action' => PengajuanCuti::STATUS_DIBATALKAN,
            'selected_ids' => [$dibatalkan->id],
        ])->assertSessionHas('success', '1 pengajuan cuti berhasil diproses menjadi Dibatalkan.');

        $this->assertSame(PengajuanCuti::STATUS_DITOLAK, $ditolak->refresh()->status);
        $this->assertSame(PengajuanCuti::STATUS_DIBATALKAN, $dibatalkan->refresh()->status);
    }

    public function test_bulk_review_rejects_processed_rows_without_partially_updating_pending_rows(): void
    {
        $this->actingAsAdmin();
        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $pegawaiPertama = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Adit Pegawai',
        ]);
        $pegawaiKedua = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Budi Pegawai',
        ]);
        $pending = $this->createPengajuan($pegawaiPertama, $periodeCuti, $jenisCuti);
        $processed = $this->createPengajuan($pegawaiKedua, $periodeCuti, $jenisCuti, [
            'status' => PengajuanCuti::STATUS_DISETUJUI,
        ]);

        $this->postJson(route('pengajuan-cuti.review'), [
            'action' => PengajuanCuti::STATUS_DITOLAK,
            'selected_ids' => [$pending->id, $processed->id],
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.selected_ids.0',
                "Pengajuan NUP {$pegawaiKedua->nip} bukan berstatus Diajukan.",
            );

        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pending->refresh()->status);
        $this->assertSame(PengajuanCuti::STATUS_DISETUJUI, $processed->refresh()->status);
    }

    public function test_user_without_approval_permission_cannot_review_requests(): void
    {
        [$user] = $this->actingAsEmployee();

        $this->post(route('pengajuan-cuti.review'), [
            'action' => PengajuanCuti::STATUS_DISETUJUI,
            'selected_ids' => [1],
        ])->assertForbidden();

        $this->assertDatabaseCount('pengajuan_cutis', 0);
    }

    public function test_index_redirects_unauthenticated_users_to_login(): void
    {
        $this->get(route('pengajuan-cuti.index'))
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
            'kode' => 'cuti_applicant',
            'nama' => 'Pemohon Cuti',
            'scope' => 'self',
        ]);
        $permissionIds = [];
        foreach (['cuti.view', 'cuti.create'] as $permissionCode) {
            $permission = Permission::create([
                'modul_kode' => 'simpeg',
                'menu' => 'Cuti',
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

    public function test_three_stage_cuti_approval_workflow_atasan_sdm_and_wr2(): void
    {
        $this->seed(\Database\Seeders\HakAksesSeeder::class);
        $this->seed(\Database\Seeders\JenisValidasiSeeder::class);

        $modul = \App\Models\Modul::firstOrCreate(
            ['kode' => 'simpeg'],
            ['nama' => 'SIMPEG', 'is_active' => true, 'urutan' => 1]
        );
        $unitLpti = \App\Models\UnitKerja::create([
            'kode' => 'LPTI',
            'nama' => 'Lembaga Pengembangan Teknologi Informasi',
            'jenis' => 'lembaga',
        ]);
        $jabatanWr1 = \App\Models\JenisJabatanStruktural::create(['kode' => 'WR1', 'nama' => 'Wakil Rektor I']);
        $jabatanWr2 = \App\Models\JenisJabatanStruktural::create(['kode' => 'WR2', 'nama' => 'Wakil Rektor II']);

        $roleStaff = Role::where('kode', 'staff')->firstOrFail();
        $roleKepala = Role::where('kode', 'kepala_lembaga')->firstOrFail();
        $roleKabidSdm = Role::where('kode', 'kabid_sdm')->firstOrFail();
        $rolePimpinanUniv = Role::where('kode', 'pimpinan_universitas')->firstOrFail();

        $staffUser = User::create([
            'name' => 'Staff LPTI',
            'username' => 'staff_lpti',
            'email' => 'staff.lpti@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        \App\Models\UserRole::create([
            'user_id' => $staffUser->id,
            'modul_id' => $modul->id,
            'role_id' => $roleStaff->id,
            'unit_kerja_id' => $unitLpti->id,
        ]);
        $staffPegawai = Pegawai::create([
            'user_id' => $staffUser->id,
            'nip' => '202600001',
            'nama' => 'Staff LPTI',
            'unit_kerja_id' => $unitLpti->id,
        ]);

        $atasanUser = User::create([
            'name' => 'Kepala LPTI',
            'username' => 'kepala_lpti',
            'email' => 'kepala.lpti@uis.ac.id',
            'roles' => 'kepala_lembaga',
            'password' => 'password123',
        ]);
        \App\Models\UserRole::create([
            'user_id' => $atasanUser->id,
            'modul_id' => $modul->id,
            'role_id' => $roleKepala->id,
            'unit_kerja_id' => $unitLpti->id,
        ]);

        $sdmUser = User::create([
            'name' => 'Kabid SDM',
            'username' => 'kabid_sdm_test',
            'email' => 'sdm@uis.ac.id',
            'roles' => 'kabid_sdm',
            'password' => 'password123',
        ]);
        \App\Models\UserRole::create([
            'user_id' => $sdmUser->id,
            'modul_id' => $modul->id,
            'role_id' => $roleKabidSdm->id,
        ]);

        $wr1User = User::create([
            'name' => 'Wakil Rektor I',
            'username' => 'wr1_test',
            'email' => 'wr1@uis.ac.id',
            'roles' => 'pimpinan_universitas',
            'password' => 'password123',
        ]);
        \App\Models\UserRole::create([
            'user_id' => $wr1User->id,
            'modul_id' => $modul->id,
            'role_id' => $rolePimpinanUniv->id,
            'jenis_jabatan_struktural_id' => $jabatanWr1->id,
        ]);

        $wr2User = User::create([
            'name' => 'Wakil Rektor II',
            'username' => 'wr2_test',
            'email' => 'wr2@uis.ac.id',
            'roles' => 'pimpinan_universitas',
            'password' => 'password123',
        ]);
        \App\Models\UserRole::create([
            'user_id' => $wr2User->id,
            'modul_id' => $modul->id,
            'role_id' => $rolePimpinanUniv->id,
            'jenis_jabatan_struktural_id' => $jabatanWr2->id,
        ]);

        $periodeCuti = $this->createPeriodeCuti();
        $jenisCuti = $this->createJenisCuti();
        $this->createJatah($staffPegawai, $periodeCuti, $jenisCuti, 12);

        // Staff mengajukan cuti -> mulai pada Tahap 1/3 (Menunggu Atasan)
        $this->actingAs($staffUser)
            ->withSession(['active_role_id' => $roleStaff->id])
            ->post(route('pengajuan-cuti.store'), [
                'periode_cuti_id' => $periodeCuti->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-06-08',
                'tanggal_selesai' => '2026-06-09',
                'keperluan' => 'Urusan keluarga',
            ])
            ->assertRedirect();

        $pengajuan = PengajuanCuti::query()->sole();
        $this->assertSame(1, $pengajuan->current_step);
        $this->assertSame(3, $pengajuan->total_steps);
        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pengajuan->status);
        $this->assertSame('Menunggu Atasan (1/3)', $pengajuan->statusLabel());

        // SDM & WR II tidak boleh memvalidasi di Tahap 1
        $this->actingAs($sdmUser)
            ->withSession(['active_role_id' => $roleKabidSdm->id])
            ->postJson(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertUnprocessable();

        $this->actingAs($wr2User)
            ->withSession(['active_role_id' => $rolePimpinanUniv->id])
            ->postJson(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertUnprocessable();

        // Tahap 1: Atasan menyetujui -> lanjut ke Tahap 2/3 (Menunggu SDM)
        $this->actingAs($atasanUser)
            ->withSession(['active_role_id' => $roleKepala->id])
            ->post(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(2, $pengajuan->current_step);
        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pengajuan->status);
        $this->assertSame('Menunggu SDM (2/3)', $pengajuan->statusLabel());

        // Tahap 2: Kabid SDM menyetujui -> lanjut ke Tahap 3/3 (Menunggu WR II)
        $this->actingAs($sdmUser)
            ->withSession(['active_role_id' => $roleKabidSdm->id])
            ->post(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(3, $pengajuan->current_step);
        $this->assertSame(PengajuanCuti::STATUS_DIAJUKAN, $pengajuan->status);
        $this->assertSame('Menunggu WR II (3/3)', $pengajuan->statusLabel());

        // WR I tidak boleh memvalidasi Tahap 3 (khusus WR II)
        $this->actingAs($wr1User)
            ->withSession(['active_role_id' => $rolePimpinanUniv->id])
            ->postJson(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertUnprocessable();

        // Tahap 3: WR II menyetujui -> status final Disetujui
        $this->actingAs($wr2User)
            ->withSession(['active_role_id' => $rolePimpinanUniv->id])
            ->post(route('pengajuan-cuti.review'), [
                'action' => PengajuanCuti::STATUS_DISETUJUI,
                'selected_ids' => [$pengajuan->id],
            ])
            ->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(PengajuanCuti::STATUS_DISETUJUI, $pengajuan->status);
        $this->assertSame(3, $pengajuan->approvalLogs()->count());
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
    private function createPengajuan(
        Pegawai $pegawai,
        PeriodeCuti $periodeCuti,
        JenisCuti $jenisCuti,
        array $attributes = [],
    ): PengajuanCuti {
        return PengajuanCuti::factory()->create(array_merge([
            'pegawai_id' => $pegawai->id,
            'periode_cuti_id' => $periodeCuti->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => '2026-03-02',
            'tanggal_selesai' => '2026-03-03',
            'lama_cuti' => 2,
            'keperluan' => 'Keperluan keluarga',
            'status' => PengajuanCuti::STATUS_DIAJUKAN,
        ], $attributes));
    }
}
