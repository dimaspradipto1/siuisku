<?php

namespace Database\Seeders;

use App\Models\LevelTunjanganStruktural;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\PeriodePayroll;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TunjanganFungsionalDosen;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PayrollOktoberSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PayrollMasterSeeder::class);

        $service = app(PayrollCalculationService::class);
        $service->syncMissingProfiles();

        $levels = LevelTunjanganStruktural::query()->get()->keyBy('level');
        $fungsionals = TunjanganFungsionalDosen::query()->get()->keyBy('kode');
        $defaultSumberDana = SumberDana::query()->where('kode', 'YYS-OPS')->first();
        $defaultStatusPajak = StatusPajak::query()->where('kode', 'TK/0')->first();

        // Enrich profiles from NUP UIS.xlsx if available on disk
        $excelPath = 'd:/3. Data Dimas/13. Sistem UIS/6. SIUISKU/NUP UIS.xlsx';
        if (is_file($excelPath)) {
            $reader = IOFactory::load($excelPath);
            $rows = $reader->getActiveSheet()->toArray(null, true, true, true);

            foreach ($rows as $r) {
                $no = trim((string) ($r['A'] ?? ''));
                if (! is_numeric($no)) {
                    continue;
                }

                $fullName = trim((string) ($r['B'] ?? ''));
                $jabatan = trim((string) ($r['C'] ?? ''));
                $tglMasukRaw = trim((string) ($r['D'] ?? ''));
                $nup = preg_replace('/\s+/', '', trim((string) ($r['E'] ?? '')));

                $pegawai = null;
                if ($nup !== '') {
                    $pegawai = Pegawai::query()->where('nip', $nup)->first();
                }
                if (! $pegawai && $fullName !== '') {
                    $cleanName = trim(explode(',', preg_replace('/^((?:Assoc\.\s*Prof\.|Prof\.|Dr\.|Dr,|Ir\.|drg\.|dr\.|Hj\.|H\.)\s*)+/i', '', $fullName))[0]);
                    $pegawai = Pegawai::query()->where('nama', 'like', "%{$cleanName}%")->first();
                }

                if (! $pegawai) {
                    continue;
                }

                $levelNum = $this->resolveLevel($jabatan);
                $fungKode = $this->resolveFungsionalDosenKode($fullName, $jabatan, $levelNum);
                $tmt = $this->parseDate($tglMasukRaw);

                PegawaiPayrollProfile::updateOrCreate(
                    ['pegawai_id' => $pegawai->id],
                    [
                        'jenjang_pendidikan' => $this->resolveJenjang($fullName),
                        'tmt_kerja' => $tmt,
                        'status_pajak_id' => $defaultStatusPajak?->id,
                        'level_struktural_id' => $levels->get($levelNum)?->id ?? $levels->get(9)?->id,
                        'tunjangan_fungsional_dosen_id' => $fungKode ? $fungsionals->get($fungKode)?->id : null,
                        'sumber_dana_id' => $defaultSumberDana?->id,
                        'tunjangan_transport' => 200000,
                        'tunjangan_rumah' => 200000,
                        'ikut_bpjs' => true,
                        'is_active' => true,
                    ],
                );
            }
        }

        // Create Periode Payroll Oktober 2026 (cut-off 25 Sep 2026 - 25 Okt 2026)
        $periodeOktober = PeriodePayroll::updateOrCreate(
            ['kode' => '2026-10'],
            [
                'nama' => 'Payroll Oktober 2026',
                'tahun' => 2026,
                'bulan' => 10,
                'tanggal_mulai' => '2026-09-25',
                'tanggal_selesai' => '2026-10-25',
                'tanggal_bayar' => '2026-10-30',
                'sumber_dana_id' => $defaultSumberDana?->id,
                'status' => 'draft',
                'catatan' => 'Cut-off presensi 25 September 2026 s.d. 25 Oktober 2026.',
            ],
        );

        $result = $service->generateForPeriod($periodeOktober);
        $this->command?->info("Payroll Oktober 2026 berhasil digenerate: {$result['count']} pegawai, Total Bruto Rp ".number_format($result['total_bruto'], 0, ',', '.').', Total THP Rp '.number_format($result['total_thp'], 0, ',', '.'));
    }

    private function resolveLevel(string $jabatan): int
    {
        $j = mb_strtolower($jabatan);
        if ($j === 'rektor') return 1;
        if (str_contains($j, 'wakil rektor')) return 2;
        if (str_contains($j, 'dekan') && ! str_contains($j, 'wakil')) return 3;
        if (str_contains($j, 'ka. baa') || str_contains($j, 'ka. bau') || str_contains($j, 'ka. bka') || str_contains($j, 'ka. lpp') || str_contains($j, 'ka. lpm') || str_contains($j, 'ka. lembaga') || str_contains($j, 'kepala perpustakaan')) return 4;
        if (str_contains($j, 'wakil dekan')) return 5;
        if (str_contains($j, 'kabid') || str_contains($j, 'pascasarjana') || str_contains($j, 's2')) return 6;
        if (str_contains($j, 'ka. prodi') || str_contains($j, 'kaprodi')) return 7;
        if (str_contains($j, 'sekretaris prodi') || str_contains($j, 'sekprodi') || str_contains($j, 'kepala laboratorium') || str_contains($j, 'ka. upmi') || str_contains($j, 'ka. uppm') || str_contains($j, 'gkm') || str_contains($j, 'kepala tata usaha')) return 8;

        return 9;
    }

    private function resolveFungsionalDosenKode(string $fullName, string $jabatan, int $level): ?string
    {
        $lower = mb_strtolower($fullName);
        if (str_contains($lower, 'assoc. prof')) return 'LK';
        if (str_contains($lower, 'prof.')) return 'GB';
        if (preg_match('/\bDr[\.,]/', $fullName) || str_contains($lower, 'ph.d')) return 'L';
        if ($level <= 8 && preg_match('/\b(m\.\w+|mm|mt|mkm|mkkk|mpp)\b/i', $fullName)) return 'AA';

        return null;
    }

    private function resolveJenjang(string $fullName): string
    {
        $lower = mb_strtolower($fullName);
        if (preg_match('/\bDr[\.,]/', $fullName) || str_contains($lower, 'ph.d') || str_contains($lower, 'prof.')) return 'S3';
        if (preg_match('/\b(m\.\w+|mm|mt|mkm|mkkk|mpp)\b/i', $fullName)) return 'S2';
        if (preg_match('/\b(s\.\w+|se|st|sm|skm|skl|sh|ss|dr\.|drg\.)\b/i', $fullName)) return 'S1';
        if (preg_match('/\b(amd|a\.md)\b/i', $fullName)) return 'D3';

        return 'SMA/SMK';
    }

    private function parseDate(string $raw): ?string
    {
        if ($raw === '') return null;
        $raw = str_replace(['Juli ', 'Jan '], ['01-07-', '01-01-'], $raw);
        foreach (['d-m-Y', 'm/d/Y', 'Y-m-d', 'd/m/Y'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $raw);
                if ($d && $d->year >= 1980 && $d->year <= 2030) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}
