<?php

namespace App\Imports;

use App\Http\Controllers\InsentifPanitiaController;
use App\Models\InsentifPanitia;
use App\Models\Pegawai;
use App\Models\PinjamanPegawai;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class InsentifPanitiaImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public int $deductedCount = 0;

    public int $totalDeducted = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(
        private readonly ?int $createdBy = null,
    ) {}

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->errors[] = 'File Excel tidak memiliki baris data.';

            return;
        }

        $pegawais = Pegawai::query()
            ->select(['id', 'nip', 'nama', 'gelar_depan', 'gelar_belakang'])
            ->get();

        $byNip = [];
        $byCleanName = [];
        foreach ($pegawais as $p) {
            if (filled($p->nip)) {
                $byNip[mb_strtolower(trim((string) $p->nip))] = $p;
            }
            $cleanNama = self::normalizeName((string) $p->nama);
            if ($cleanNama !== '') {
                $byCleanName[$cleanNama] = $p;
            }
            $cleanFull = self::normalizeName((string) ($p->nama_lengkap ?? $p->nama));
            if ($cleanFull !== '') {
                $byCleanName[$cleanFull] = $p;
            }
        }

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // Row 1 = heading
            $data = $this->extractRow($row->toArray());

            // Lewati baris kosong total
            if ($data['pegawai_key'] === '' && $data['nama_kegiatan'] === '' && $data['nominal_bruto'] === 0) {
                continue;
            }

            $pegawai = $this->findPegawai($data['pegawai_key'], $byNip, $byCleanName, $pegawais);
            if (! $pegawai) {
                $this->errors[] = "Baris {$rowNumber}: Pegawai \"{$data['pegawai_key']}\" tidak ditemukan.";

                continue;
            }

            if ($data['nama_kegiatan'] === '') {
                $this->errors[] = "Baris {$rowNumber}: Nama Kegiatan / Panitia wajib diisi.";

                continue;
            }

            if ($data['nominal_bruto'] < 1000) {
                $this->errors[] = "Baris {$rowNumber}: Nominal Bruto minimal Rp 1.000.";

                continue;
            }

            $tanggalCair = $this->parseDate($data['tanggal_cair']);
            if (! $tanggalCair) {
                $this->errors[] = "Baris {$rowNumber}: Format Tanggal Pencairan tidak valid (gunakan YYYY-MM-DD).";

                continue;
            }

            $periodeKode = substr($tanggalCair, 0, 7);
            $status = in_array($data['status'], [InsentifPanitia::STATUS_DRAFT, InsentifPanitia::STATUS_DICAIRKAN], true)
                ? $data['status']
                : InsentifPanitia::STATUS_DICAIRKAN;
            $persen = min((float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN, max(0.0, $data['persen_potongan']));

            DB::transaction(function () use ($pegawai, $data, $tanggalCair, $periodeKode, $status, $persen): void {
                $insentif = InsentifPanitia::create([
                    'pegawai_id' => $pegawai->id,
                    'nama_kegiatan' => mb_substr($data['nama_kegiatan'], 0, 200),
                    'jabatan_panitia' => $data['jabatan_panitia'] !== '' ? mb_substr($data['jabatan_panitia'], 0, 120) : null,
                    'periode_kode' => $periodeKode,
                    'tanggal_cair' => $tanggalCair,
                    'nominal_bruto' => $data['nominal_bruto'],
                    'persen_potongan_pinjaman' => 0,
                    'potongan_pinjaman' => 0,
                    'nominal_bersih' => $data['nominal_bruto'],
                    'status' => $status,
                    'catatan' => $data['catatan'] !== '' ? mb_substr($data['catatan'], 0, 500) : null,
                    'created_by' => $this->createdBy,
                ]);

                if ($status === InsentifPanitia::STATUS_DICAIRKAN && $persen > 0) {
                    $deducted = InsentifPanitiaController::applyAutomaticLoanDeduction($insentif, $persen, $this->createdBy);
                    if ($deducted > 0) {
                        $this->deductedCount++;
                        $this->totalDeducted += $deducted;
                    }
                }

                $this->imported++;
            });
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{pegawai_key: string, nama_kegiatan: string, jabatan_panitia: string, tanggal_cair: mixed, nominal_bruto: int, persen_potongan: float, status: string, catatan: string}
     */
    private function extractRow(array $raw): array
    {
        $pick = static function (array $keys) use ($raw): mixed {
            foreach ($keys as $key) {
                if (array_key_exists($key, $raw) && $raw[$key] !== null && trim((string) $raw[$key]) !== '') {
                    return $raw[$key];
                }
            }

            return null;
        };

        $pegawaiKey = trim((string) ($pick(['nama_pegawai_nup', 'nama_pegawai', 'pegawai', 'nup', 'nip', 'nama']) ?? ''));
        $kegiatan = trim((string) ($pick(['nama_kegiatan_panitia', 'nama_kegiatan', 'kegiatan', 'panitia', 'kepanitiaan']) ?? ''));
        $jabatan = trim((string) ($pick(['jabatan_panitia', 'jabatan', 'posisi']) ?? ''));
        $tanggal = $pick(['tanggal_pencairan_yyyy_mm_dd', 'tanggal_pencairan', 'tanggal_cair', 'tanggal', 'tgl_cair']);

        $brutoRaw = $pick(['nominal_bruto', 'nominal_insentif_bruto', 'nominal', 'insentif', 'jumlah', 'bruto']);
        $bruto = $this->parseMoney($brutoRaw);

        $persenRaw = $pick(['potong_pinjaman', 'potong_pinjaman_persen', 'persen_potongan_pinjaman', 'persen_potongan', 'persen']);
        $persen = $persenRaw !== null
            ? (float) str_replace(['%', ',', ' '], ['', '.', ''], (string) $persenRaw)
            : (float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN;

        $statusRaw = mb_strtolower(trim((string) ($pick(['status_dicairkandraft', 'status_pencairan', 'status']) ?? 'dicairkan')));
        $catatan = trim((string) ($pick(['catatan', 'keterangan', 'note']) ?? ''));

        return [
            'pegawai_key' => $pegawaiKey,
            'nama_kegiatan' => $kegiatan,
            'jabatan_panitia' => $jabatan,
            'tanggal_cair' => $tanggal,
            'nominal_bruto' => $bruto,
            'persen_potongan' => $persen,
            'status' => $statusRaw,
            'catatan' => $catatan,
        ];
    }

    /**
     * @param  array<string, Pegawai>  $byNip
     * @param  array<string, Pegawai>  $byCleanName
     */
    private function findPegawai(string $key, array $byNip, array $byCleanName, Collection $pegawais): ?Pegawai
    {
        if ($key === '') {
            return null;
        }

        $lower = mb_strtolower($key);
        if (isset($byNip[$lower])) {
            return $byNip[$lower];
        }

        $clean = self::normalizeName($key);
        if ($clean !== '' && isset($byCleanName[$clean])) {
            return $byCleanName[$clean];
        }

        if (mb_strlen($clean) >= 4) {
            return $pegawais->first(function (Pegawai $p) use ($clean): bool {
                $pClean = self::normalizeName((string) $p->nama);

                return $pClean !== '' && (str_contains($pClean, $clean) || str_contains($clean, $pClean));
            });
        }

        return null;
    }

    private static function normalizeName(string $name): string
    {
        $clean = preg_replace('/^((?:Assoc\.\s*Prof\.|Prof\.|Dr\.|Dr,|Ir\.|Drs\.|drg\.|dr\.|Hj\.|H\.)\s*)+/i', '', trim($name)) ?? $name;
        $clean = rtrim(trim(explode(',', $clean)[0]), '.');
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return mb_strtolower($clean);
    }

    private function parseMoney(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value) || is_float($value)) {
            return max(0, (int) round((float) $value));
        }
        $str = trim((string) $value);
        // Hilangkan Rp, spasi, dan pemisah ribuan (titik/koma)
        $str = preg_replace('/[^\d.,-]/', '', $str) ?? '';
        // Jika format 1.500.000,00 -> buang desimal ,00 lalu buang titik
        if (preg_match('/,\d{1,2}$/', $str)) {
            $str = preg_replace('/,\d{1,2}$/', '', $str) ?? $str;
        } elseif (preg_match('/\.\d{1,2}$/', $str) && substr_count($str, '.') === 1 && strlen(explode('.', $str)[0]) <= 3 === false) {
            $str = preg_replace('/\.\d{1,2}$/', '', $str) ?? $str;
        }
        $digits = preg_replace('/[^\d]/', '', $str) ?? '';

        return $digits !== '' ? (int) $digits : 0;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return now('Asia/Jakarta')->toDateString();
        }
        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
        $str = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd M Y', 'd F Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $str);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
