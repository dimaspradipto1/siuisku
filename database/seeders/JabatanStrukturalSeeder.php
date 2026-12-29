<?php

namespace Database\Seeders;

use App\Models\JabatanStruktural;
use App\Models\JenisJabatanStruktural;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class JabatanStrukturalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $unitUis = UnitKerja::whereIn('kode', ['171033', 'UIS'])->first();
        $unitBaak = UnitKerja::where('kode', 'BAAK')->first();
        $unitPerpus = UnitKerja::where('kode', 'PERPUS')->first();
        $unitBauk = UnitKerja::where('kode', 'BAUK')->first();
        $unitLpti = UnitKerja::where('kode', 'LPTI')->first();
        $unitLppm = UnitKerja::where('kode', 'LPPM')->first();
        $unitLpmi = UnitKerja::where('kode', 'LPMI')->first();
        $unitBiro3 = UnitKerja::where('kode', 'BKAKP')->first();
        $unitFeb = UnitKerja::where('kode', 'FEB')->first();
        $unitFt = UnitKerja::whereIn('kode', ['FST', 'FT'])->first();
        $unitFik = UnitKerja::whereIn('kode', ['FIKES', 'FIK'])->first();

        $jenisMap = JenisJabatanStruktural::pluck('id', 'kode');
        $urutan = 1;

        $upsert = function (
            string $kode,
            string $nama,
            string $singkatan,
            ?int $parentId,
            ?int $unitId,
            bool $isPimpinan = true,
        ) use ($jenisMap, &$urutan): JabatanStruktural {
            return JabatanStruktural::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $nama,
                    'singkatan' => $singkatan,
                    'jenis_jabatan_struktural_id' => $jenisMap[$kode] ?? null,
                    'parent_id' => $parentId,
                    'unit_kerja_id' => $unitId,
                    'is_pimpinan' => $isPimpinan,
                    'is_active' => true,
                    'urutan' => $urutan++,
                ],
            );
        };

        // 1. Pimpinan Universitas
        $rektor = $upsert('R', 'Rektor', 'Rektor', null, $unitUis?->id);
        $wr1 = $upsert('WR1', 'Wakil Rektor I', 'WR I', $rektor->id, $unitUis?->id);
        $wr2 = $upsert('WR2', 'Wakil Rektor II', 'WR II', $rektor->id, $unitUis?->id);
        $wr3 = $upsert('WR3', 'Wakil Rektor III', 'WR III', $rektor->id, $unitUis?->id);

        // 2. Dekan Fakultas
        $dekanFeb = $upsert('DFB', 'Dekan Fakultas Ekonomi dan Bisnis', 'Dekan FEB', $rektor->id, $unitFeb?->id);
        $dekanFt = $upsert('DFT', 'Dekan Fakultas Sains dan Teknologi', 'Dekan FST', $rektor->id, $unitFt?->id);
        $dekanFik = $upsert('DFK', 'Dekan Fakultas Ilmu Kesehatan', 'Dekan FIKES', $rektor->id, $unitFik?->id);

        // 3. Kepala Biro, Lembaga & UPT (terpisah sesuai OTK 2024-2029)
        $kaBaak = $upsert('KBBAAK', 'Ka. Biro Administrasi Akademik Kemahasiswaan (BAAK)', 'Ka. BAAK', $wr1->id, $unitBaak?->id);
        $upsert('KPERP', 'Kepala Perpustakaan', 'Ka. Perpus', $wr1->id, $unitPerpus?->id);
        $kaBauk = $upsert('KBBAUK', 'Ka. Biro Administrasi Umum dan Keuangan (BAUK)', 'Ka. BAUK', $wr2->id, $unitBauk?->id);
        $upsert('KLPTI', 'Kepala LPTI', 'Ka. LPTI', $wr2->id, $unitLpti?->id);
        $kaBiro3 = $upsert('KBKAPP', 'Ka. Biro Kemahasiswaan, Alumni, Kerjasama, Perencanaan dan Pengembangan', 'Ka. Biro III', $wr3->id, $unitBiro3?->id);
        $kaLppm = $upsert('KLPPM', 'Ka. LPPM', 'Ka. LPPM', $rektor->id, $unitLppm?->id);
        $kaLpmi = $upsert('KLPMI', 'Ka. LPMI', 'Ka. LPMI', $rektor->id, $unitLpmi?->id);

        // 4. Kepala Bidang (17 Kabid di bawah Biro & Lembaga masing-masing)
        // BAAK
        $upsert('KBAKAD', 'Kabid. Akademik', 'Kabid. Akademik', $kaBaak->id, $unitBaak?->id);
        $upsert('KBALK', 'Kabid. Administrasi dan Layanan Kemahasiswaan', 'Kabid. ALK', $kaBaak->id, $unitBaak?->id);
        // BAUK
        $upsert('KBKEU', 'Kabid. Keuangan', 'Kabid. Keuangan', $kaBauk->id, $unitBauk?->id);
        $kaSdm = $upsert('KBSDMU', 'Kabid. SDM dan Umum', 'Kabid. SDM', $kaBauk->id, $unitBauk?->id);
        $upsert('OPSDM', 'Operator SDM', 'Op. SDM', $kaSdm->id, $unitBauk?->id, false);
        $upsert('STKEP', 'Staff Kepegawaian', 'Staf Kepeg.', $kaSdm->id, $unitBauk?->id, false);
        $upsert('KBSARP', 'Kabid. Sarana dan Prasarana', 'Kabid. Sarpras', $kaBauk->id, $unitBauk?->id);
        // Biro III
        $upsert('KBHP', 'Kabid. Humas dan Publikasi', 'Kabid. Humas', $kaBiro3->id, $unitBiro3?->id);
        $upsert('KBKJS', 'Kabid. Kerjasama', 'Kabid. Kerjasama', $kaBiro3->id, $unitBiro3?->id);
        $upsert('KBKMH', 'Kabid. Kemahasiswaan', 'Kabid. Kemahasiswaan', $kaBiro3->id, $unitBiro3?->id);
        $upsert('KBPKAK', 'Kabid. Pusat Karir, Alumni dan Kewirausahaan', 'Kabid. PKAK', $kaBiro3->id, $unitBiro3?->id);
        $upsert('KBPP', 'Kabid. Perencanaan dan Pengembangan', 'Kabid. PP', $kaBiro3->id, $unitBiro3?->id);
        // LPPM
        $upsert('KBPEN', 'Kabid. Penelitian', 'Kabid. Penelitian', $kaLppm->id, $unitLppm?->id);
        $upsert('KBPKM', 'Kabid. Pengabdian Kepada Masyarakat', 'Kabid. PKM', $kaLppm->id, $unitLppm?->id);
        $upsert('KBHKI', 'Kabid. HAKI dan Publikasi', 'Kabid. HAKI', $kaLppm->id, $unitLppm?->id);
        // LPMI
        $upsert('KBSPMI', 'Kabid. Pengembangan SPMI dan SDM SPMI', 'Kabid. SPMI', $kaLpmi->id, $unitLpmi?->id);
        $upsert('KBSOSPM', 'Kabid. Sosialisasi SPMI dan Kerjasama SPMI', 'Kabid. Sos. SPMI', $kaLpmi->id, $unitLpmi?->id);
        $upsert('KBAKDOK', 'Kabid. Akreditasi dan Dokumentasi', 'Kabid. Akreditasi', $kaLpmi->id, $unitLpmi?->id);
        $upsert('KBEAM', 'Kabid. Evaluasi dan Audit Mutu', 'Kabid. Audit Mutu', $kaLpmi->id, $unitLpmi?->id);

        // 5. Wakil Dekan, Kaprodi & Sekprodi
        // FEB
        $upsert('WFB1', 'Wakil Dekan I Fakultas Ekonomi dan Bisnis', 'WD I FEB', $dekanFeb->id, $unitFeb?->id);
        $upsert('WFB2', 'Wakil Dekan II Fakultas Ekonomi dan Bisnis', 'WD II FEB', $dekanFeb->id, $unitFeb?->id);
        $kpMm = $upsert('KPMM', 'Ketua Program Studi Pascasarjana Magister Manajemen', 'Kaprodi MM', $dekanFeb->id, $unitFeb?->id);
        $upsert('SPMM', 'Sekretaris Prodi Pascasarjana Magister Manajemen', 'Sekprodi MM', $kpMm->id, $unitFeb?->id, false);
        $kpMnj = $upsert('KPMNJ', 'Ketua Program Studi S1 Manajemen', 'Kaprodi MNJ', $dekanFeb->id, $unitFeb?->id);
        $upsert('SPMNJ', 'Sekretaris Prodi S1 Manajemen', 'Sekprodi MNJ', $kpMnj->id, $unitFeb?->id, false);
        $kpAkt = $upsert('KPAKT', 'Ketua Program Studi S1 Akuntansi', 'Kaprodi AKT', $dekanFeb->id, $unitFeb?->id);
        $upsert('SPAKT', 'Sekretaris Prodi S1 Akuntansi', 'Sekprodi AKT', $kpAkt->id, $unitFeb?->id, false);

        // FST
        $upsert('WFT1', 'Wakil Dekan I Fakultas Sains dan Teknologi', 'WD I FST', $dekanFt->id, $unitFt?->id);
        $upsert('WFT2', 'Wakil Dekan II Fakultas Sains dan Teknologi', 'WD II FST', $dekanFt->id, $unitFt?->id);
        $kpTi = $upsert('KPTI', 'Ketua Program Studi Teknik Industri', 'Kaprodi TI', $dekanFt->id, $unitFt?->id);
        $upsert('SPTI', 'Sekretaris Program Studi Teknik Industri', 'Sekprodi TI', $kpTi->id, $unitFt?->id, false);
        $kpTisi = $upsert('KPTISI', 'Ketua Program Studi Teknik Informatika dan Prodi Sistem Informasi', 'Kaprodi TI/SI', $dekanFt->id, $unitFt?->id);
        $upsert('SPTISI', 'Sekretaris Program Studi Teknik Informatika dan Prodi Sistem Informasi', 'Sekprodi TI/SI', $kpTisi->id, $unitFt?->id, false);
        $kpTlp = $upsert('KPTLP', 'Ketua Program Studi Teknik Logistik dan Perkapalan', 'Kaprodi TL/TP', $dekanFt->id, $unitFt?->id);
        $upsert('SPTLP', 'Sekretaris Program Studi Teknik Logistik dan Perkapalan', 'Sekprodi TL/TP', $kpTlp->id, $unitFt?->id, false);

        // FIKES
        $upsert('WFK1', 'Wakil Dekan I Fakultas Ilmu Kesehatan', 'WD I FIKES', $dekanFik->id, $unitFik?->id);
        $upsert('WFK2', 'Wakil Dekan II Fakultas Ilmu Kesehatan', 'WD II FIKES', $dekanFik->id, $unitFik?->id);
        $kpK3 = $upsert('KPK3', 'Ketua Program Studi K3', 'Kaprodi K3', $dekanFik->id, $unitFik?->id);
        $upsert('SPK3', 'Sekretaris Prodi K3', 'Sekprodi K3', $kpK3->id, $unitFik?->id, false);
        $kpKesl = $upsert('KPKESL', 'Ketua Program Studi Kesling', 'Kaprodi Kesling', $dekanFik->id, $unitFik?->id);
        $upsert('SPKESL', 'Sekretaris Prodi Kesling', 'Sekprodi Kesling', $kpKesl->id, $unitFik?->id, false);
    }
}
