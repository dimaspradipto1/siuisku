<?php

namespace App\Services;

use App\Http\Controllers\InsentifPanitiaController;
use App\Models\InsentifPanitia;
use App\Models\Pegawai;
use App\Models\PinjamanPegawai;
use App\Models\TahunInsentif;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InsentifPanitiaExcelService
{
    public static function headings(): array
    {
        return [
            'Nama Pegawai / NUP',
            'Nama Kegiatan / Panitia',
            'Jabatan Panitia',
            'Tanggal Pencairan (YYYY-MM-DD)',
            'Nominal Bruto',
            'Potong Pinjaman (%)',
            'Status (dicairkan/draft)',
            'Catatan',
        ];
    }

    public static function sampleRows(): array
    {
        return [
            [
                'Muhammad Ropianto',
                'Panitia Wisuda XV',
                'Koordinator LPTI',
                now('Asia/Jakarta')->toDateString(),
                1500000,
                50,
                'dicairkan',
                'SK Panitia No. 01/UIS/2026',
            ],
            [
                'Dimas Pradipto',
                'Panitia PMB 2026',
                'Anggota',
                now('Asia/Jakarta')->toDateString(),
                1000000,
                50,
                'draft',
                'Menunggu pencairan',
            ],
        ];
    }

    public static function applyTemplateStyles(Worksheet $sheet): void
    {
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1D3A8A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->getStyle('A2:H3')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFE2E8F0'],
                ],
            ],
        ]);
        $sheet->getStyle('E2:E3')->getNumberFormat()->setFormatCode('#,##0');
    }

    public function downloadTemplateFallback(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Insentif Panitia');
        $sheet->fromArray(self::headings(), null, 'A1');
        $sheet->fromArray(self::sampleRows(), null, 'A2');
        self::applyTemplateStyles($sheet);
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'template-insentif-panitia.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{imported: int, deductedCount: int, totalDeducted: int, errors: array<int, string>}
     */
    public function importFileFallback(UploadedFile $file, ?int $createdBy = null): array
    {
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $spreadsheet = $reader->load($file->getRealPath());
        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $headers = array_map(
            static fn ($h) => trim((string) preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim((string) $h))), '_'),
            array_shift($rawRows) ?? []
        );

        $collection = new Collection;
        foreach ($rawRows as $r) {
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $r[$idx] ?? null;
                }
            }
            $collection->push(new Collection($assoc));
        }

        return $this->importRows($collection, $createdBy);
    }

    /**
     * @return array{imported: int, deductedCount: int, totalDeducted: int, errors: array<int, string>}
     */
    public function importRows(Collection $rows, ?int $createdBy = null): array
    {
        $result = [
            'imported' => 0,
            'deductedCount' => 0,
            'totalDeducted' => 0,
            'errors' => [],
        ];

        if ($rows->isEmpty()) {
            $result['errors'][] = 'File Excel tidak memiliki baris data.';

            return $result;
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
            $rowNumber = $index + 2;
            $data = $this->extractRow($row instanceof Collection ? $row->toArray() : (array) $row);

            if ($data['pegawai_key'] === '' && $data['nama_kegiatan'] === '' && $data['nominal_bruto'] === 0) {
                continue;
            }

            $pegawai = $this->findPegawai($data['pegawai_key'], $byNip, $byCleanName, $pegawais);
            if (! $pegawai) {
                $result['errors'][] = "Baris {$rowNumber}: Pegawai \"{$data['pegawai_key']}\" tidak ditemukan.";

                continue;
            }

            if ($data['nama_kegiatan'] === '') {
                $result['errors'][] = "Baris {$rowNumber}: Nama Kegiatan / Panitia wajib diisi.";

                continue;
            }

            if ($data['nominal_bruto'] < 1000) {
                $result['errors'][] = "Baris {$rowNumber}: Nominal Bruto minimal Rp 1.000.";

                continue;
            }

            $tanggalCair = $this->parseDate($data['tanggal_cair']);
            if (! $tanggalCair) {
                $result['errors'][] = "Baris {$rowNumber}: Format Tanggal Pencairan tidak valid (gunakan YYYY-MM-DD).";

                continue;
            }

            $periodeKode = substr($tanggalCair, 0, 7);
            $status = in_array($data['status'], [InsentifPanitia::STATUS_DRAFT, InsentifPanitia::STATUS_DICAIRKAN], true)
                ? $data['status']
                : InsentifPanitia::STATUS_DICAIRKAN;
            $persen = min((float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN, max(0.0, $data['persen_potongan']));

            DB::transaction(function () use ($pegawai, $data, $tanggalCair, $periodeKode, $status, $persen, $createdBy, &$result): void {
                TahunInsentif::ensureYear((int) substr($periodeKode, 0, 4));
                $targetPegawaiId = InsentifPanitiaController::resolveCanonicalPegawaiId((int) $pegawai->id);

                $insentif = InsentifPanitia::create([
                    'pegawai_id' => $targetPegawaiId,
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
                    'created_by' => $createdBy,
                ]);

                if ($status === InsentifPanitia::STATUS_DICAIRKAN && $persen > 0) {
                    $deducted = InsentifPanitiaController::applyAutomaticLoanDeduction($insentif, $persen, $createdBy);
                    if ($deducted > 0) {
                        $result['deductedCount']++;
                        $result['totalDeducted'] += $deducted;
                    }
                }

                $result['imported']++;
            });
        }

        return $result;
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

        $statusRaw = mb_strtolower(trim((string) ($pick(['status_dicairkandraft', 'status_dicairkan_draft', 'status_pencairan', 'status']) ?? 'dicairkan')));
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
        $str = preg_replace('/[^\d.,-]/', '', $str) ?? '';
        if (preg_match('/,\d{1,2}$/', $str)) {
            $str = preg_replace('/,\d{1,2}$/', '', $str) ?? $str;
        } elseif (preg_match('/\.\d{1,2}$/', $str) && substr_count($str, '.') === 1 && strlen(explode('.', $str)[0]) > 3) {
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
