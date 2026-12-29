<?php

namespace Tests\Feature;

use App\Models\DokumenInternal;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenInternalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_view_internal_document_with_recipients_and_activity_details(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $recipient = Pegawai::create([
            'nip' => '1000000001',
            'nama' => 'Pegawai Penerima',
        ]);
        $pejabat = Pegawai::create([
            'nip' => '1000000002',
            'nama' => 'Pejabat Penetap',
        ]);

        $this->actingAs($admin)
            ->get(route('dokumen-internal.index'))
            ->assertOk()
            ->assertSee('Daftar Dokumen Internal')
            ->assertSee('Jenis Dokumen')
            ->assertSee('Menu Referensi')
            ->assertSee('Status Dokumen')
            ->assertSee('selectAllDokumenInternal')
            ->assertSee(route('dokumen-internal.index'), false);

        $this->get(route('dokumen-internal.create'))
            ->assertOk()
            ->assertSee('Cari Pegawai')
            ->assertSee('Nama Pejabat Penetap')
            ->assertSee('Tambah Kegiatan');

        $response = $this->post(route('dokumen-internal.store'), [
            'no_dokumen' => '539/UIS.R/SK/X/2024',
            'nama_dokumen' => 'SK Panitia Wisuda',
            'uraian_singkat' => '<script>alert(1)</script>',
            'url_dokumen' => 'https://example.test/document',
            'tanggal_dokumen' => '2024-10-22',
            'jenis_dokumen' => 'Surat Keputusan',
            'menu_referensi' => 'Penunjang Lain',
            'status_dokumen' => 'Baru',
            'tingkat' => 'Universitas',
            'pejabat_penetap_id' => $pejabat->id,
            'validator_id' => $pejabat->id,
            'user_id' => 999,
            'file' => UploadedFile::fake()->create('panitia-wisuda.pdf', 100, 'application/pdf'),
            'penerima' => [
                ['pegawai_id' => $recipient->id, 'peran' => 'Ketua', 'kum' => '3.50'],
            ],
            'kegiatan' => [
                [
                    'nama_kegiatan' => 'Panitia Wisuda Universitas',
                    'jenis_kegiatan' => 'Panitia/badan pada perguruan tinggi',
                    'instansi' => 'Universitas Ibnu Sina',
                    'tingkat' => 'Universitas',
                    'tanggal_mulai' => '2024-10-22',
                    'kategori_kegiatan' => 'Sebagai Ketua',
                ],
            ],
        ]);
        $dokumenInternal = DokumenInternal::query()->sole();

        $response
            ->assertRedirect(route('dokumen-internal.show', $dokumenInternal))
            ->assertSessionHas('success', 'Dokumen internal berhasil ditambahkan.');

        $dokumenInternal->load(['penerimas', 'kegiatans']);
        $this->assertSame('539/UIS.R/SK/X/2024', $dokumenInternal->no_dokumen);
        $this->assertSame($admin->id, $dokumenInternal->user_id);
        $this->assertSame($recipient->id, $dokumenInternal->penerimas->sole()->id);
        $this->assertSame('Ketua', $dokumenInternal->penerimas->sole()->pivot->peran);
        $this->assertSame('Panitia Wisuda Universitas', $dokumenInternal->kegiatans->sole()->nama_kegiatan);
        Storage::disk('local')->assertExists($dokumenInternal->file_path);

        $this->get(route('dokumen-internal.show', $dokumenInternal))
            ->assertOk()
            ->assertSee('Panitia Wisuda Universitas')
            ->assertSee('Pegawai Penerima')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('dokumen-internal.file', $dokumenInternal))->assertOk();
    }

    public function test_admin_can_filter_update_and_delete_internal_documents(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $pegawai = Pegawai::create([
            'nip' => '1000000010',
            'nama' => 'Pegawai Penerima',
        ]);
        $dokumenInternal = $this->createDocument($admin, [
            'file_path' => 'dokumen-internal/lama.pdf',
            'file_name' => 'lama.pdf',
        ]);
        Storage::disk('local')->put('dokumen-internal/lama.pdf', 'old document');
        $dokumenInternal->penerimas()->attach($pegawai->id, [
            'peran' => 'Anggota',
            'kum' => '1.00',
        ]);
        $dokumenInternal->kegiatans()->create([
            'nama_kegiatan' => 'Kegiatan Lama',
            'jenis_kegiatan' => 'Seminar',
            'instansi' => 'Universitas Ibnu Sina',
            'tingkat' => 'Lokal',
            'tanggal_mulai' => '2026-01-01',
            'kategori_kegiatan' => 'Peserta',
        ]);

        $this->actingAs($admin)
            ->get(route('dokumen-internal.edit', $dokumenInternal))
            ->assertOk()
            ->assertSee('Kegiatan Lama')
            ->assertSee('name="kegiatan[0][tanggal_mulai]" value="2026-01-01"', false);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('dokumen-internal.index', [
                'draw' => 1,
                'jenis_dokumen' => 'Surat Tugas',
            ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.no_dokumen', 'DOC-100');

        $this->put(route('dokumen-internal.update', $dokumenInternal), [
            'no_dokumen' => 'DOC-100',
            'nama_dokumen' => 'Dokumen Diperbarui',
            'tanggal_dokumen' => '2026-01-01',
            'jenis_dokumen' => 'Surat Tugas',
            'menu_referensi' => 'Pengajaran',
            'status_dokumen' => 'Dalam Proses',
            'tingkat' => 'Nasional',
            'penerima' => [
                ['pegawai_id' => $pegawai->id, 'peran' => 'Koordinator', 'kum' => '2.75'],
            ],
        ])
            ->assertRedirect(route('dokumen-internal.show', $dokumenInternal))
            ->assertSessionHas('success', 'Dokumen internal berhasil diperbarui.');

        $this->assertDatabaseHas('dokumen_internals', [
            'id' => $dokumenInternal->id,
            'nama_dokumen' => 'Dokumen Diperbarui',
            'file_path' => 'dokumen-internal/lama.pdf',
        ]);
        $this->assertDatabaseHas('dokumen_internal_pegawais', [
            'dokumen_internal_id' => $dokumenInternal->id,
            'pegawai_id' => $pegawai->id,
            'peran' => 'Koordinator',
            'kum' => '2.75',
        ]);
        $this->assertDatabaseCount('dokumen_internal_kegiatans', 0);
        Storage::disk('local')->assertExists('dokumen-internal/lama.pdf');

        $this->delete(route('dokumen-internal.destroy', $dokumenInternal))
            ->assertRedirect(route('dokumen-internal.index'))
            ->assertSessionHas('success', 'Dokumen internal berhasil dihapus.');

        $this->assertDatabaseMissing('dokumen_internals', ['id' => $dokumenInternal->id]);
        Storage::disk('local')->assertMissing('dokumen-internal/lama.pdf');
    }

    public function test_admin_can_filter_internal_documents_by_type_reference_and_status(): void
    {
        $admin = $this->createAdmin();
        $this->createDocument($admin);
        $this->createDocument($admin, [
            'no_dokumen' => 'DOC-101',
            'nama_dokumen' => 'Dokumen Jenis',
            'jenis_dokumen' => 'Surat Keputusan',
        ]);
        $this->createDocument($admin, [
            'no_dokumen' => 'DOC-102',
            'nama_dokumen' => 'Dokumen Referensi',
            'menu_referensi' => 'Penelitian',
        ]);
        $this->createDocument($admin, [
            'no_dokumen' => 'DOC-103',
            'nama_dokumen' => 'Dokumen Status',
            'status_dokumen' => 'Disetujui',
        ]);

        $this->actingAs($admin);

        foreach ([
            ['jenis_dokumen' => 'Surat Keputusan', 'nama_dokumen' => 'Dokumen Jenis'],
            ['menu_referensi' => 'Penelitian', 'nama_dokumen' => 'Dokumen Referensi'],
            ['status_dokumen' => 'Disetujui', 'nama_dokumen' => 'Dokumen Status'],
        ] as $filter) {
            $expectedName = $filter['nama_dokumen'];
            unset($filter['nama_dokumen']);

            $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->getJson(route('dokumen-internal.index', ['draw' => 1] + $filter))
                ->assertOk()
                ->assertJsonPath('recordsTotal', 1)
                ->assertJsonPath('data.0.nama_dokumen', $expectedName);
        }
    }

    public function test_invalid_internal_document_is_rejected_without_persisting_data(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('dokumen-internal.create'))
            ->post(route('dokumen-internal.store'), [
                'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
                'penerima' => [],
            ])
            ->assertRedirect(route('dokumen-internal.create'))
            ->assertSessionHasErrors(['no_dokumen', 'nama_dokumen', 'penerima', 'file']);

        $this->assertDatabaseCount('dokumen_internals', 0);
        $this->assertDatabaseCount('dokumen_internal_pegawais', 0);
    }

    public function test_user_without_employee_view_permission_cannot_access_internal_documents(): void
    {
        $user = User::create([
            'name' => 'Staff',
            'username' => 'staff',
            'email' => 'staff@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->get(route('dokumen-internal.index'))
            ->assertForbidden();
    }

    public function test_admin_can_bulk_delete_internal_documents(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $firstDocument = $this->createDocument($admin, ['file_path' => 'dokumen-internal/first.pdf']);
        $secondDocument = $this->createDocument($admin, [
            'no_dokumen' => 'DOC-101',
            'file_path' => 'dokumen-internal/second.pdf',
        ]);
        Storage::disk('local')->put('dokumen-internal/first.pdf', 'first');
        Storage::disk('local')->put('dokumen-internal/second.pdf', 'second');

        $this->actingAs($admin)
            ->delete(route('dokumen-internal.bulk-destroy'), [
                'dokumen_ids' => [$firstDocument->id, $secondDocument->id],
            ])
            ->assertRedirect(route('dokumen-internal.index'))
            ->assertSessionHas('success', 'Dokumen internal yang dipilih berhasil dihapus.');

        $this->assertDatabaseCount('dokumen_internals', 0);
        Storage::disk('local')->assertMissing('dokumen-internal/first.pdf');
        Storage::disk('local')->assertMissing('dokumen-internal/second.pdf');
    }

    public function test_admin_can_export_all_and_single_employee_documents_as_zip_with_excel(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $staffUser = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimas_zip',
            'email' => 'dimas.zip@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $pegawai = Pegawai::create([
            'user_id' => $staffUser->id,
            'nip' => '20269911',
            'nama' => 'Dimas Pradipto',
        ]);

        Storage::disk('local')->put('dokumen-internal/kk.pdf', '%PDF-1.4 KK');
        Storage::disk('local')->put('dokumen-internal/ktp.pdf', '%PDF-1.4 KTP');

        $this->createDocument($staffUser, [
            'no_dokumen' => 'DOC-ZIP-1',
            'nama_dokumen' => 'KK',
            'file_path' => 'dokumen-internal/kk.pdf',
            'file_name' => '3. KK.pdf',
        ]);
        $this->createDocument($staffUser, [
            'no_dokumen' => 'DOC-ZIP-2',
            'nama_dokumen' => 'KTP',
            'file_path' => 'dokumen-internal/ktp.pdf',
            'file_name' => '4. KTP.pdf',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('dokumen-internal.export-zip'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $zipFile = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($zipFile) === true);

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('REKAP_DOKUMEN_INTERNAL.xlsx', $entries);
        $this->assertCount(3, $entries); // Excel + KK + KTP

        // Single employee ZIP export
        $this->actingAs($admin)
            ->get(route('dokumen-internal.export-zip', ['pegawai_id' => $pegawai->id, 'user_id' => $staffUser->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/zip');
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createDocument(User $user, array $overrides = []): DokumenInternal
    {
        return DokumenInternal::create(array_merge([
            'user_id' => $user->id,
            'no_dokumen' => 'DOC-100',
            'nama_dokumen' => 'Dokumen Pengajaran',
            'tanggal_dokumen' => '2026-01-01',
            'jenis_dokumen' => 'Surat Tugas',
            'menu_referensi' => 'Pengajaran',
            'status_dokumen' => 'Baru',
            'tingkat' => 'Universitas',
        ], $overrides));
    }
}
