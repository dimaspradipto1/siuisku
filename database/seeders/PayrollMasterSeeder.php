<?php

namespace Database\Seeders;

use App\Models\JenisPinjaman;
use App\Models\KomponenGaji;
use App\Models\LevelTunjanganStruktural;
use App\Models\ParameterPayroll;
use App\Models\PeriodePayroll;
use App\Models\PotonganRutin;
use App\Models\SkalaGajiPokok;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TarifTerBulanan;
use App\Models\TunjanganFungsionalDosen;
use Illuminate\Database\Seeder;

class PayrollMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedStatusPajak();
        $this->seedTarifTer();
        $this->seedSumberDana();
        $this->seedKomponenGaji();
        $this->seedSkalaGajiPokok();
        $this->seedLevelTunjanganStruktural();
        $this->seedTunjanganFungsionalDosen();
        $this->seedPotonganRutin();
        $this->seedJenisPinjaman();
        ParameterPayroll::current();
        $this->seedPeriodePayroll();
    }

    private function seedStatusPajak(): void
    {
        $rows = [
            ['kode' => 'TK/0', 'nama' => 'Tidak Kawin, 0 Tanggungan', 'kategori_ter' => 'A', 'ptkp_tahunan' => 54000000],
            ['kode' => 'TK/1', 'nama' => 'Tidak Kawin, 1 Tanggungan', 'kategori_ter' => 'A', 'ptkp_tahunan' => 58500000],
            ['kode' => 'K/0', 'nama' => 'Kawin, 0 Tanggungan', 'kategori_ter' => 'A', 'ptkp_tahunan' => 58500000],
            ['kode' => 'TK/2', 'nama' => 'Tidak Kawin, 2 Tanggungan', 'kategori_ter' => 'B', 'ptkp_tahunan' => 63000000],
            ['kode' => 'TK/3', 'nama' => 'Tidak Kawin, 3 Tanggungan', 'kategori_ter' => 'B', 'ptkp_tahunan' => 67500000],
            ['kode' => 'K/1', 'nama' => 'Kawin, 1 Tanggungan', 'kategori_ter' => 'B', 'ptkp_tahunan' => 63000000],
            ['kode' => 'K/2', 'nama' => 'Kawin, 2 Tanggungan', 'kategori_ter' => 'B', 'ptkp_tahunan' => 67500000],
            ['kode' => 'K/3', 'nama' => 'Kawin, 3 Tanggungan', 'kategori_ter' => 'C', 'ptkp_tahunan' => 72000000],
        ];

        foreach ($rows as $row) {
            StatusPajak::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedTarifTer(): void
    {
        $brackets = [
            'A' => [
                [0, 0.00], [5400001, 0.25], [5650001, 0.50], [5950001, 0.75], [6300001, 1.00],
                [6750001, 1.25], [7500001, 1.50], [8550001, 1.75], [9650001, 2.00], [10050001, 2.25],
                [10350001, 2.50], [10700001, 3.00], [11050001, 3.50], [11600001, 4.00], [12500001, 5.00],
                [13750001, 6.00], [15100001, 7.00], [16950001, 8.00], [19750001, 9.00], [24150001, 10.00],
                [26450001, 11.00], [28000001, 12.00], [30050001, 13.00], [32400001, 14.00], [35400001, 15.00],
                [39100001, 16.00], [43850001, 17.00], [47800001, 18.00], [51400001, 19.00], [56300001, 20.00],
                [62200001, 21.00], [68600001, 22.00], [77500001, 23.00], [89000001, 24.00], [103000001, 25.00],
                [125000001, 26.00], [157000001, 27.00], [206000001, 28.00], [337000001, 29.00], [454000001, 30.00],
                [550000001, 31.00], [695000001, 32.00], [910000001, 33.00], [1400000001, 34.00],
            ],
            'B' => [
                [0, 0.00], [6200001, 0.25], [6500001, 0.50], [6850001, 0.75], [7300001, 1.00],
                [9200001, 1.50], [10750001, 2.00], [11250001, 2.50], [11600001, 3.00], [12600001, 4.00],
                [13600001, 5.00], [14950001, 6.00], [16400001, 7.00], [18450001, 8.00], [21850001, 9.00],
                [26000001, 10.00], [27700001, 11.00], [29350001, 12.00], [31450001, 13.00], [33950001, 14.00],
                [37100001, 15.00], [41100001, 16.00], [45800001, 17.00], [49500001, 18.00], [53800001, 19.00],
                [58500001, 20.00], [64000001, 21.00], [71000001, 22.00], [80000001, 23.00], [93000001, 24.00],
                [109000001, 25.00], [129000001, 26.00], [163000001, 27.00], [211000001, 28.00], [374000001, 29.00],
                [459000001, 30.00], [555000001, 31.00], [704000001, 32.00], [957000001, 33.00], [1405000001, 34.00],
            ],
            'C' => [
                [0, 0.00], [6600001, 0.25], [6950001, 0.50], [7350001, 0.75], [7800001, 1.00],
                [8850001, 1.25], [9800001, 1.50], [10950001, 1.75], [11200001, 2.00], [12050001, 3.00],
                [12950001, 4.00], [14150001, 5.00], [15550001, 6.00], [17050001, 7.00], [19500001, 8.00],
                [22700001, 9.00], [26600001, 10.00], [28100001, 11.00], [30100001, 12.00], [32600001, 13.00],
                [35400001, 14.00], [38900001, 15.00], [43000001, 16.00], [47400001, 17.00], [51200001, 18.00],
                [55800001, 19.00], [60400001, 20.00], [66700001, 21.00], [74500001, 22.00], [83200001, 23.00],
                [95600001, 24.00], [110000001, 25.00], [134000001, 26.00], [169000001, 27.00], [221000001, 28.00],
                [390000001, 29.00], [463000001, 30.00], [561000001, 31.00], [709000001, 32.00], [965000001, 33.00],
                [1419000001, 34.00],
            ],
        ];

        foreach ($brackets as $kategori => $list) {
            $total = count($list);
            foreach ($list as $idx => [$bawah, $tarif]) {
                $atas = $idx + 1 < $total ? $list[$idx + 1][0] - 1 : null;
                TarifTerBulanan::updateOrCreate(
                    ['kategori_ter' => $kategori, 'batas_bawah' => $bawah],
                    ['batas_atas' => $atas, 'tarif_persen' => $tarif],
                );
            }
        }
    }

    private function seedSumberDana(): void
    {
        $rows = [
            ['kode' => 'YYS-OPS', 'nama' => 'Kas Yayasan Operasional', 'metode_pembayaran' => 'transfer_bank', 'nama_bank' => 'BSI / BNI', 'atas_nama' => 'Yayasan Pendidikan Ibnu Sina Batam', 'keterangan' => 'Sumber utama payroll pegawai tetap & struktural'],
            ['kode' => 'UIS-MDR', 'nama' => 'Dana Mandiri Universitas', 'metode_pembayaran' => 'transfer_bank', 'nama_bank' => 'BNI', 'atas_nama' => 'Universitas Ibnu Sina', 'keterangan' => 'Honorarium, insentif, dan tenaga kontrak/part-time'],
            ['kode' => 'HIBAH', 'nama' => 'Dana Hibah / Proyek', 'metode_pembayaran' => 'transfer_bank', 'nama_bank' => 'Mandiri', 'atas_nama' => 'LPPM Universitas Ibnu Sina', 'keterangan' => 'Pembayaran honor kegiatan hibah & penelitian'],
        ];

        foreach ($rows as $row) {
            SumberDana::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedKomponenGaji(): void
    {
        $rows = [
            // Pendapatan Tetap
            ['kode' => 'GP', 'nama' => 'Gaji Pokok', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'skala_gp', 'nilai_default' => 0, 'kena_pajak' => true, 'masuk_bpjs' => true, 'urutan' => 1],
            ['kode' => 'T_STRUK', 'nama' => 'Tunjangan Jabatan Struktural', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => true, 'masuk_bpjs' => true, 'urutan' => 2],
            ['kode' => 'T_FUNG', 'nama' => 'Tunjangan Jabatan Fungsional', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => true, 'masuk_bpjs' => true, 'urutan' => 3],
            ['kode' => 'T_KEL', 'nama' => 'Tunjangan Keluarga', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => true, 'masuk_bpjs' => true, 'urutan' => 4],
            ['kode' => 'T_TRANS', 'nama' => 'Tunjangan Transportasi', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'nominal_tetap', 'nilai_default' => 200000, 'kena_pajak' => true, 'masuk_bpjs' => false, 'urutan' => 5],
            ['kode' => 'T_RUMAH', 'nama' => 'Tunjangan Rumah', 'jenis' => 'pendapatan', 'sifat' => 'tetap', 'metode_hitung' => 'nominal_tetap', 'nilai_default' => 200000, 'kena_pajak' => true, 'masuk_bpjs' => false, 'urutan' => 6],
            // Pendapatan Variabel
            ['kode' => 'INSENTIF', 'nama' => 'Insentif / Honor Tambahan', 'jenis' => 'pendapatan', 'sifat' => 'variabel', 'metode_hitung' => 'manual', 'nilai_default' => 0, 'kena_pajak' => true, 'masuk_bpjs' => false, 'urutan' => 7],
            // Potongan Statutori
            ['kode' => 'POT_JHT', 'nama' => 'Iuran JHT Pegawai (2%)', 'jenis' => 'potongan', 'sifat' => 'tetap', 'metode_hitung' => 'persentase', 'nilai_default' => 2.00, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 11],
            ['kode' => 'POT_JP', 'nama' => 'Iuran Pensiun / JP Pegawai (1%)', 'jenis' => 'potongan', 'sifat' => 'tetap', 'metode_hitung' => 'persentase', 'nilai_default' => 1.00, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 12],
            ['kode' => 'POT_KES', 'nama' => 'Iuran BPJS Kesehatan Pegawai', 'jenis' => 'potongan', 'sifat' => 'tetap', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 1.00, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 13],
            ['kode' => 'POT_PPH21', 'nama' => 'PPh 21 (TER PP 58/2023)', 'jenis' => 'potongan', 'sifat' => 'variabel', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 14],
            // Potongan Internal
            ['kode' => 'POT_NGAJI', 'nama' => 'Potongan Pengajian', 'jenis' => 'potongan', 'sifat' => 'tetap', 'metode_hitung' => 'nominal_tetap', 'nilai_default' => 10000, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 15],
            ['kode' => 'POT_INFAQ', 'nama' => 'Potongan Infaq', 'jenis' => 'potongan', 'sifat' => 'variabel', 'metode_hitung' => 'manual', 'nilai_default' => 0, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 16],
            ['kode' => 'POT_HADIR', 'nama' => 'Potongan Kehadiran', 'jenis' => 'potongan', 'sifat' => 'variabel', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 17],
            ['kode' => 'POT_PBANK', 'nama' => 'Potongan Pinjaman Bank', 'jenis' => 'potongan', 'sifat' => 'variabel', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 18],
            ['kode' => 'POT_PYYS', 'nama' => 'Potongan Pinjaman Yayasan', 'jenis' => 'potongan', 'sifat' => 'variabel', 'metode_hitung' => 'rumus_sistem', 'nilai_default' => 0, 'kena_pajak' => false, 'masuk_bpjs' => false, 'urutan' => 19],
        ];

        foreach ($rows as $row) {
            KomponenGaji::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedSkalaGajiPokok(): void
    {
        $years = [0, 2, 4, 6, 8, 10, 12, 14, 16, 18, 20, 22, 24, 26, 28, 30];
        $matrix = [
            'SMA/SMK' => [4550000, 4641000, 4734000, 4828000, 4925000, 5024000, 5124000, 5227000, 5331000, 5438000, 5546000, 5657000, 5771000, 5886000, 6004000, 6124000],
            'D3' => [4600000, 4692000, 4786000, 4882000, 4979000, 5079000, 5180000, 5284000, 5390000, 5497000, 5607000, 5720000, 5834000, 5951000, 6070000, 6191000],
            'S1' => [4750000, 4845000, 4942000, 5041000, 5142000, 5244000, 5349000, 5456000, 5565000, 5677000, 5790000, 5906000, 6024000, 6145000, 6268000, 6393000],
            'S2' => [5100000, 5202000, 5306000, 5412000, 5520000, 5631000, 5743000, 5858000, 5975000, 6095000, 6217000, 6341000, 6468000, 6597000, 6729000, 6864000],
            'S3' => [5350000, 5457000, 5566000, 5677000, 5791000, 5907000, 6025000, 6145000, 6268000, 6394000, 6522000, 6652000, 6785000, 6921000, 7059000, 7200000],
        ];

        foreach ($matrix as $jenjang => $values) {
            foreach ($years as $idx => $year) {
                SkalaGajiPokok::updateOrCreate(
                    ['jenjang_pendidikan' => $jenjang, 'masa_kerja_tahun' => $year],
                    ['gaji_pokok' => $values[$idx], 'is_active' => true],
                );
            }
        }
    }

    private function seedLevelTunjanganStruktural(): void
    {
        $rows = [
            ['level' => 1, 'nama' => 'Rektor', 'tunjangan_bulanan' => 3750000, 'koefisien_fungsional' => 1.25, 'cakupan_jabatan' => 'Rektor'],
            ['level' => 2, 'nama' => 'Wakil Rektor', 'tunjangan_bulanan' => 1400000, 'koefisien_fungsional' => 1.00, 'cakupan_jabatan' => 'Wakil Rektor I, II, III'],
            ['level' => 3, 'nama' => 'Dekan', 'tunjangan_bulanan' => 1100000, 'koefisien_fungsional' => 0.95, 'cakupan_jabatan' => 'Dekan FEB, FST, FIKES'],
            ['level' => 4, 'nama' => 'Ka. Lembaga & Ka. Biro', 'tunjangan_bulanan' => 587500, 'koefisien_fungsional' => 0.90, 'cakupan_jabatan' => 'Ka. LPPM, Ka. LPMI, Ka. BAAK, Ka. BAUK, Ka. BKAK, Ka. LPTI'],
            ['level' => 5, 'nama' => 'Wakil Dekan', 'tunjangan_bulanan' => 487500, 'koefisien_fungsional' => 0.85, 'cakupan_jabatan' => 'Wakil Dekan I & II semua fakultas'],
            ['level' => 6, 'nama' => 'Kabid, Kaprodi S2/S3', 'tunjangan_bulanan' => 387500, 'koefisien_fungsional' => 0.80, 'cakupan_jabatan' => 'Semua Kabid (lembaga & biro), Kaprodi S2/S3'],
            ['level' => 7, 'nama' => 'Kaprodi S1', 'tunjangan_bulanan' => 287500, 'koefisien_fungsional' => 0.75, 'cakupan_jabatan' => 'Kaprodi S1 semua fakultas'],
            ['level' => 8, 'nama' => 'Sekprodi, Ka. Labor', 'tunjangan_bulanan' => 187500, 'koefisien_fungsional' => 0.70, 'cakupan_jabatan' => 'Sekprodi, Ka. Lab, Ka. UPPM/UPMI, GKM, Kepala Divisi/Sub Bidang'],
            ['level' => 9, 'nama' => 'Staf, Laboran, Pustakawan', 'tunjangan_bulanan' => 0, 'koefisien_fungsional' => 0.65, 'cakupan_jabatan' => 'Seluruh staf, laboran, asisten lab, pustakawan'],
        ];

        foreach ($rows as $row) {
            LevelTunjanganStruktural::updateOrCreate(['level' => $row['level']], $row + ['is_active' => true]);
        }
    }

    private function seedTunjanganFungsionalDosen(): void
    {
        $rows = [
            ['kode' => 'TP', 'nama' => 'Tenaga Pengajar', 'tunjangan_dasar' => 250000, 'urutan' => 1],
            ['kode' => 'AA', 'nama' => 'Asisten Ahli', 'tunjangan_dasar' => 500000, 'urutan' => 2],
            ['kode' => 'L', 'nama' => 'Lektor', 'tunjangan_dasar' => 900000, 'urutan' => 3],
            ['kode' => 'LK', 'nama' => 'Lektor Kepala', 'tunjangan_dasar' => 1500000, 'urutan' => 4],
            ['kode' => 'GB', 'nama' => 'Guru Besar', 'tunjangan_dasar' => 2500000, 'urutan' => 5],
        ];

        foreach ($rows as $row) {
            TunjanganFungsionalDosen::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedPotonganRutin(): void
    {
        $rows = [
            ['kode' => 'PENGAJIAN', 'nama' => 'Potongan Pengajian Bulanan', 'cakupan' => 'semua_pegawai', 'tipe_nilai' => 'nominal', 'nilai' => 10000, 'keterangan' => 'Dipotong rutin dari seluruh pegawai setiap bulan'],
            ['kode' => 'INFAQ', 'nama' => 'Potongan Infaq Sukarela', 'cakupan' => 'tertentu', 'tipe_nilai' => 'nominal', 'nilai' => 0, 'keterangan' => 'Nominal disesuaikan per pegawai bila mengikuti'],
        ];

        foreach ($rows as $row) {
            PotonganRutin::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedJenisPinjaman(): void
    {
        $rows = [
            ['kode' => 'P-YYS', 'nama' => 'Pinjaman Yayasan', 'sumber_pinjaman' => 'Yayasan Pendidikan Ibnu Sina', 'maks_tenor_bulan' => 24, 'bunga_persen' => 0, 'keterangan' => 'Pinjaman lunak tanpa bunga dari yayasan'],
            ['kode' => 'P-BANK', 'nama' => 'Pinjaman Bank (Payroll Deduction)', 'sumber_pinjaman' => 'Bank Mitra', 'maks_tenor_bulan' => 60, 'bunga_persen' => 0, 'keterangan' => 'Cicilan pinjaman bank melalui potong gaji'],
            ['kode' => 'P-KOP', 'nama' => 'Pinjaman Koperasi Pegawai', 'sumber_pinjaman' => 'Koperasi UIS', 'maks_tenor_bulan' => 12, 'bunga_persen' => 0, 'keterangan' => 'Pinjaman simpan pinjam koperasi internal'],
            ['kode' => 'KASBON', 'nama' => 'Kasbon Darurat', 'sumber_pinjaman' => 'Kas Operasional', 'maks_tenor_bulan' => 3, 'bunga_persen' => 0, 'keterangan' => 'Pinjaman jangka pendek potong gaji bulan berikutnya'],
        ];

        foreach ($rows as $row) {
            JenisPinjaman::updateOrCreate(['kode' => $row['kode']], $row + ['is_active' => true]);
        }
    }

    private function seedPeriodePayroll(): void
    {
        $defaultSumberDana = SumberDana::query()->where('kode', 'YYS-OPS')->first();
        $now = now();
        $tahun = (int) $now->year;
        $bulan = (int) $now->month;
        $kode = sprintf('%04d-%02d', $tahun, $bulan);
        $endDate = $now->copy()->day(25);
        $startDate = $endDate->copy()->subMonthNoOverflow()->day(25);
        $payDate = $now->copy()->endOfMonth();

        PeriodePayroll::updateOrCreate(
            ['kode' => $kode],
            [
                'nama' => 'Payroll '.$now->translatedFormat('F Y'),
                'tahun' => $tahun,
                'bulan' => $bulan,
                'tanggal_mulai' => $startDate->toDateString(),
                'tanggal_selesai' => $endDate->toDateString(),
                'tanggal_bayar' => $payDate->toDateString(),
                'sumber_dana_id' => $defaultSumberDana?->id,
                'status' => 'draft',
                'catatan' => 'Cut-off presensi tanggal 25 ke 25.',
            ],
        );
    }
}
