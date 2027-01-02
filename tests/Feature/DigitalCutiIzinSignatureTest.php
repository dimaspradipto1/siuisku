<?php

namespace Tests\Feature;

use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PeriodeCuti;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\PengajuanCutiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DigitalCutiIzinSignatureTest extends TestCase
{
    use RefreshDatabase;

    private const FAKE_SIG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    public function test_staff_digital_cuti_submission_and_a4_letter_with_digital_signatures(): void
    {
        $unit = UnitKerja::create(['kode' => 'LPTI', 'nama' => 'Lembaga Pengembangan Teknologi Informasi (LPTI)']);
        $jenisCuti = JenisCuti::create(['kode' => 'THN', 'nama' => 'Tahunan', 'standar_cuti' => 12]);
        PeriodeCuti::create([
            'kode' => 'PC-2027',
            'nama' => 'Periode Cuti 2027',
            'tanggal_mulai' => '2027-01-01',
            'tanggal_selesai' => '2027-12-31',
        ]);

        $staffUser = User::create([
            'name' => 'Dimas Pradipto, S.Kom., M.Kom.',
            'username' => 'dimas_test',
            'email' => 'dimas_test@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password123',
        ]);
        $staffPegawai = Pegawai::create([
            'user_id' => $staffUser->id,
            'nip' => '3332409085',
            'nama' => 'Dimas Pradipto, S.Kom., M.Kom.',
            'alamat_jalan' => 'Griya Pratma Blok B No. 34 - Batu Aji',
            'no_hp_utama' => '082283736481',
            'unit_kerja_id' => $unit->id,
        ]);

        $penggantiPegawai = Pegawai::create([
            'nip' => '3332409099',
            'nama' => 'Andi Muamar, S.Kom., M.TI.',
            'unit_kerja_id' => $unit->id,
        ]);

        $this->actingAs($staffUser)
            ->post(route('portal.cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2027-02-01',
                'tanggal_selesai' => '2027-02-03',
                'alasan' => '<p>Melaksanakan <strong>Wisuda S2</strong></p>',
                'alamat_tujuan' => '<p>Jalan Magelang Km 4.5, Sleman, DIY</p>',
                'no_hp_selama' => '082283736481',
                'pengganti_pegawai_id' => $penggantiPegawai->id,
                'pengganti_jabatan' => 'Divisi Pengembangan Aplikasi',
                'ttd_pemohon' => str_replace('data:image/png;base64,', '', self::FAKE_SIG),
                'save_signature' => 1,
            ])
            ->assertRedirect(route('portal.cuti'));

        $cuti = PengajuanCuti::query()->sole();
        $this->assertSame('Melaksanakan Wisuda S2', $cuti->keperluan);
        $this->assertSame('Jalan Magelang Km 4.5, Sleman, DIY', $cuti->alamat_tujuan);
        $this->assertSame('082283736481', $cuti->no_hp_selama);
        $this->assertSame($penggantiPegawai->id, $cuti->pengganti_pegawai_id);
        $this->assertSame('Divisi Pengembangan Aplikasi', $cuti->pengganti_jabatan);
        $this->assertSame(self::FAKE_SIG, $cuti->ttd_pemohon);
        $this->assertSame(self::FAKE_SIG, $staffUser->refresh()->digital_signature);

        // Simulasi TTD approver (Atasan, HRD Mengetahui, WR II)
        $admin = User::create([
            'name' => 'Dr. Muhammad Ropianto, M.Kom.',
            'username' => 'admin_sig',
            'email' => 'admin_sig@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password123',
        ]);
        app(PengajuanCutiService::class)->review(
            [$cuti->id],
            PengajuanCuti::STATUS_DISETUJUI,
            'Disetujui',
            $admin,
            self::FAKE_SIG,
            true,
        );
        $cuti->refresh();
        $this->assertSame(self::FAKE_SIG, $cuti->ttd_atasan);

        // Render Surat Resmi A4
        $this->actingAs($staffUser)
            ->get(route('surat.cuti.show', $cuti))
            ->assertOk()
            ->assertSee('YAYASAN PENDIDIKAN IBNU SINA BATAM')
            ->assertSee('Dimas Pradipto, S.Kom., M.Kom.')
            ->assertSee('Melaksanakan Wisuda S2')
            ->assertSee('Jalan Magelang Km 4.5, Sleman, DIY')
            ->assertSee('Andi Muamar, S.Kom., M.TI.')
            ->assertSee('Divisi Pengembangan Aplikasi')
            ->assertSee('Mengetahui,')
            ->assertSee('Hormat Saya')
            ->assertSee('Wakil Rektor II');

        // Admin/SDM mengubah pejabat penandatangan kotak tengah & kanan secara fleksibel
        $this->actingAs($admin)
            ->patch(route('surat.cuti.signers', $cuti), [
                'atasan_user_id' => $admin->id,
                'atasan_jabatan_label' => 'Plt. Kepala LPTI',
                'wr2_user_id' => $admin->id,
                'wr2_jabatan_label' => 'Rektor Universitas Ibnu Sina',
            ])
            ->assertRedirect(route('surat.cuti.show', $cuti));

        $this->actingAs($admin)
            ->get(route('surat.cuti.show', $cuti))
            ->assertOk()
            ->assertSee('Plt. Kepala LPTI')
            ->assertSee('Rektor Universitas Ibnu Sina');
    }
}
