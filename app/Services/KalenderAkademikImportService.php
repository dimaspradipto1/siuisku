<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Throwable;

class KalenderAkademikImportService
{
    /** @var array<string, int> */
    private const BULAN_MAP = [
        'januari' => 1, 'jan' => 1,
        'februari' => 2, 'pebruari' => 2, 'feb' => 2,
        'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5,
        'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7,
        'agustus' => 8, 'agu' => 8, 'ags' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12,
    ];

    /**
     * Import agenda Kalender Akademik (Gasal & Genap) dari file PDF SK Rektor.
     *
     * @return array{imported: int, updated: int, total: int, gasal: int, genap: int, first_year: ?int}
     */
    public function importFromPdf(string $absolutePath, bool $onlyHolidays = false): array
    {
        $text = $this->extractPdfText($absolutePath);
        if (mb_strlen(trim($text)) < 20) {
            throw new \RuntimeException('File PDF tidak memiliki teks yang dapat dibaca (kemungkinan hasil scan gambar). Silakan gunakan PDF asli atau unggah file Excel.');
        }

        $entries = $this->parseAcademicPdfText($text, $onlyHolidays);
        if ($entries === []) {
            throw new \RuntimeException('Tidak ditemukan baris tanggal Kalender Akademik (Gasal/Genap) yang valid di dalam file PDF.');
        }

        return $this->persistEntries($entries);
    }

    /**
     * Parse teks SK Kalender Akademik (Lampiran Gasal & Genap) menjadi daftar agenda terstruktur.
     *
     * @return array<int, array{nama: string, kategori: string, tanggal_mulai: string, tanggal_selesai: ?string, keterangan: string, semester: string}>
     */
    public function parseAcademicPdfText(string $text, bool $onlyHolidays = false): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $rawLines = explode("\n", $normalized);

        $monthsRegex = implode('|', array_keys(self::BULAN_MAP));
        $currentSemester = 'Kalender Akademik';
        $inCalendarSection = false;
        $pendingTitleParts = [];
        $entries = [];

        foreach ($rawLines as $rawLine) {
            $line = trim(preg_replace('/\s+/', ' ', $rawLine) ?? '');
            if ($line === '') {
                continue;
            }

            // Lewati kop surat, footer tanda tangan, dan header SK
            if ($this->isNoiseLine($line)) {
                $pendingTitleParts = [];

                continue;
            }

            // Deteksi bagian Semester Gasal / Genap
            if (preg_match('/Semester\s+(Gasal|Ganjil|Genap)(?:\s+(\d{4}\s*\/\s*\d{4}))?/i', $line, $sm)) {
                $inCalendarSection = true;
                $semType = stripos($sm[1], 'genap') !== false ? 'Genap' : 'Gasal';
                $ta = isset($sm[2]) ? preg_replace('/\s+/', '', $sm[2]) : '';
                $currentSemester = trim("Semester {$semType} {$ta}");
                $pendingTitleParts = [];

                continue;
            }

            if (preg_match('/^KALENDER\s+AKADEMIK\s+\d{4}/i', $line)) {
                $inCalendarSection = true;
                $pendingTitleParts = [];

                continue;
            }

            // Jika belum masuk lampiran kalender, lewati halaman SK halaman 1
            if (! $inCalendarSection) {
                continue;
            }

            // Coba ekstrak tanggal di akhir baris (4 format tanggal Indonesia)
            $dateMatch = $this->extractTrailingDateRange($line, $monthsRegex);
            if ($dateMatch !== null) {
                $inlineTitle = trim($dateMatch['prefix']);
                $titleParts = $pendingTitleParts;
                if ($inlineTitle !== '') {
                    $titleParts[] = $inlineTitle;
                }
                $pendingTitleParts = [];

                $nama = trim(preg_replace('/\s+/', ' ', implode(' ', $titleParts)) ?? '');
                if ($nama === '' || mb_strlen($nama) < 3) {
                    continue;
                }

                // Lewati baris penetapan SK seperti "Pada tanggal : 28 Juli 2026"
                if (preg_match('/^(?:pada\s+tanggal|ditetapkan|hasil\s+rapat)/i', $nama)) {
                    continue;
                }

                if ($onlyHolidays && ! preg_match('/\b(libur|cuti\s+bersama)\b/i', $nama)) {
                    continue;
                }

                $entries[] = [
                    'nama' => mb_substr($nama, 0, 150),
                    'kategori' => HariLibur::KATEGORI_AKADEMIK,
                    'tanggal_mulai' => $dateMatch['start'],
                    'tanggal_selesai' => $dateMatch['end'] !== $dateMatch['start'] ? $dateMatch['end'] : null,
                    'keterangan' => "SK Kalender Akademik — {$currentSemester}",
                    'semester' => stripos($currentSemester, 'Genap') !== false ? 'genap' : 'gasal',
                ];

                continue;
            }

            // Abaikan baris yang hanya menyebut bulan tanpa tanggal (mis. "AMI dan IKU TW 3 tahun 2026 September 2026")
            if (preg_match('/\b('.$monthsRegex.')\s+\d{4}$/i', $line) || preg_match('/^SEMESTER\s+ANTARA\b/i', $line)) {
                $pendingTitleParts = [];

                continue;
            }

            // Simpan sebagai potongan judul agenda yang wrap ke baris berikutnya (maksimal 2 baris)
            if (count($pendingTitleParts) < 2 && mb_strlen($line) <= 95) {
                $pendingTitleParts[] = $line;
            } else {
                $pendingTitleParts = [$line];
            }
        }

        return $entries;
    }

    /**
     * Import agenda Kalender Akademik dari file Excel (.xlsx, .xls, .xlsm, .ods, .csv).
     *
     * @return array{imported: int, updated: int, total: int, gasal: int, genap: int, first_year: ?int}
     */
    public function importFromExcel(string $absolutePath): array
    {
        $reader = IOFactory::createReaderForFile($absolutePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $spreadsheet = $reader->load($absolutePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            throw new \RuntimeException('File Excel tidak memiliki baris data untuk diimport.');
        }

        $headers = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $rows[0]);
        $namaIdx = $this->findCol($headers, ['nama libur / agenda', 'nama agenda', 'nama libur', 'kegiatan', 'nama']);
        $mulaiIdx = $this->findCol($headers, ['tanggal mulai', 'tgl mulai', 'tanggal', 'mulai']);
        $selesaiIdx = $this->findCol($headers, ['tanggal selesai', 'tgl selesai', 'selesai']);
        $katIdx = $this->findCol($headers, ['kategori', 'jenis']);
        $ketIdx = $this->findCol($headers, ['keterangan', 'semester', 'catatan']);

        if ($namaIdx === null || $mulaiIdx === null) {
            throw new \RuntimeException('Header Excel tidak sesuai. Kolom minimal yang wajib ada: Nama Agenda dan Tanggal Mulai.');
        }

        $entries = [];
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $nama = trim((string) ($r[$namaIdx] ?? ''));
            $start = $this->parseExcelDate($r[$mulaiIdx] ?? null);
            if ($nama === '' || $start === null) {
                continue;
            }

            $end = $selesaiIdx !== null ? $this->parseExcelDate($r[$selesaiIdx] ?? null) : null;
            if ($end !== null && $end < $start) {
                $end = null;
            }

            $rawKat = $katIdx !== null ? mb_strtolower(trim((string) ($r[$katIdx] ?? ''))) : '';
            $kategori = str_contains($rawKat, 'nasional') ? HariLibur::KATEGORI_NASIONAL : HariLibur::KATEGORI_AKADEMIK;
            $ket = $ketIdx !== null ? trim((string) ($r[$ketIdx] ?? '')) : '';

            $entries[] = [
                'nama' => mb_substr($nama, 0, 150),
                'kategori' => $kategori,
                'tanggal_mulai' => $start,
                'tanggal_selesai' => ($end !== null && $end !== $start) ? $end : null,
                'keterangan' => $ket !== '' ? $ket : 'Import Excel Kalender Akademik',
                'semester' => stripos($ket, 'genap') !== false ? 'genap' : 'gasal',
            ];
        }

        if ($entries === []) {
            throw new \RuntimeException('Tidak ada baris data tanggal yang valid pada file Excel.');
        }

        return $this->persistEntries($entries);
    }

    public function buildExcelTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kalender Akademik');

        $headers = [
            'A1' => 'Kategori',
            'B1' => 'Nama Agenda / Libur',
            'C1' => 'Tanggal Mulai',
            'D1' => 'Tanggal Selesai',
            'E1' => 'Keterangan',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }
        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $samples = [
            ['akademik', 'Libur Natal dan Tahun Baru', '2026-12-21', '2027-01-02', 'Semester Gasal 2026/2027'],
            ['akademik', 'Libur Puasa dan Hari Raya', '2027-02-08', '2027-03-13', 'Semester Genap 2026/2027'],
            ['akademik', 'Wisuda XV UIS', '2026-12-05', '', 'Semester Gasal 2026/2027'],
        ];
        $row = 2;
        foreach ($samples as $s) {
            $sheet->fromArray($s, null, "A{$row}");
            $row++;
        }

        foreach (['A' => 16, 'B' => 36, 'C' => 16, 'D' => 16, 'E' => 30] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        return $spreadsheet;
    }

    /**
     * @param  array<int, array{nama: string, kategori: string, tanggal_mulai: string, tanggal_selesai: ?string, keterangan: string, semester: string}>  $entries
     * @return array{imported: int, updated: int, total: int, gasal: int, genap: int, first_year: ?int}
     */
    private function persistEntries(array $entries): array
    {
        $imported = 0;
        $updated = 0;
        $gasal = 0;
        $genap = 0;
        $firstYear = null;
        $hasKategori = Schema::hasColumn('hari_liburs', 'kategori');

        DB::transaction(function () use ($entries, $hasKategori, &$imported, &$updated, &$gasal, &$genap, &$firstYear): void {
            foreach ($entries as $item) {
                $year = (int) substr($item['tanggal_mulai'], 0, 4);
                if ($firstYear === null || $year < $firstYear) {
                    $firstYear = $year;
                }

                if ($item['semester'] === 'genap') {
                    $genap++;
                } else {
                    $gasal++;
                }

                $query = HariLibur::query()
                    ->whereDate('tanggal_mulai', $item['tanggal_mulai'])
                    ->where('nama', $item['nama']);
                if ($hasKategori) {
                    $query->where('kategori', $item['kategori']);
                }

                $existing = $query->first();
                $payload = [
                    'nama' => $item['nama'],
                    'tanggal_mulai' => $item['tanggal_mulai'],
                    'tanggal_selesai' => $item['tanggal_selesai'],
                    'keterangan' => $item['keterangan'],
                ];
                if ($hasKategori) {
                    $payload['kategori'] = $item['kategori'];
                }

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    HariLibur::create($payload);
                    $imported++;
                }
            }
        });

        return [
            'imported' => $imported,
            'updated' => $updated,
            'total' => count($entries),
            'gasal' => $gasal,
            'genap' => $genap,
            'first_year' => $firstYear,
        ];
    }

    /**
     * @return array{prefix: string, start: string, end: string}|null
     */
    private function extractTrailingDateRange(string $line, string $monthsRegex): ?array
    {
        // 1. Lintas tahun: "21 Desember 2026 - 02 Januari 2027"
        if (preg_match('/^(.*?)\s*(\d{1,2})\s+('.$monthsRegex.')\s+(\d{4})\s*[\-–—]\s*(\d{1,2})\s+('.$monthsRegex.')\s+(\d{4})\s*$/i', $line, $m)) {
            $start = $this->makeDate((int) $m[4], $m[3], (int) $m[2]);
            $end = $this->makeDate((int) $m[7], $m[6], (int) $m[5]);
            if ($start && $end) {
                return ['prefix' => $m[1], 'start' => $start, 'end' => $end];
            }
        }

        // 2. Lintas bulan, tahun sama: "05 Agustus - 14 Agustus 2026" atau "08 Februari - 13 Maret 2027"
        if (preg_match('/^(.*?)\s*(\d{1,2})\s+('.$monthsRegex.')\s*[\-–—]\s*(\d{1,2})\s+('.$monthsRegex.')\s+(\d{4})\s*$/i', $line, $m)) {
            $endYear = (int) $m[6];
            $m1 = self::BULAN_MAP[mb_strtolower($m[3])] ?? 1;
            $m2 = self::BULAN_MAP[mb_strtolower($m[5])] ?? 1;
            $startYear = $m1 > $m2 ? $endYear - 1 : $endYear;
            $start = $this->makeDate($startYear, $m[3], (int) $m[2]);
            $end = $this->makeDate($endYear, $m[5], (int) $m[4]);
            if ($start && $end) {
                return ['prefix' => $m[1], 'start' => $start, 'end' => $end];
            }
        }

        // 3. Bulan & tahun sama: "01 - 02 Agustus 2026" atau "24 -28 Agustus 2026"
        if (preg_match('/^(.*?)\s*(\d{1,2})\s*[\-–—]\s*(\d{1,2})\s+('.$monthsRegex.')\s+(\d{4})\s*$/i', $line, $m)) {
            $start = $this->makeDate((int) $m[5], $m[4], (int) $m[2]);
            $end = $this->makeDate((int) $m[5], $m[4], (int) $m[3]);
            if ($start && $end) {
                return ['prefix' => $m[1], 'start' => $start, 'end' => $end];
            }
        }

        // 4. Tanggal tunggal: "11 Agustus 2026"
        if (preg_match('/^(.*?)\s*(\d{1,2})\s+('.$monthsRegex.')\s+(\d{4})\s*$/i', $line, $m)) {
            $start = $this->makeDate((int) $m[4], $m[3], (int) $m[2]);
            if ($start) {
                return ['prefix' => $m[1], 'start' => $start, 'end' => $start];
            }
        }

        return null;
    }

    private function makeDate(int $year, string $monthName, int $day): ?string
    {
        $month = self::BULAN_MAP[mb_strtolower(trim($monthName))] ?? null;
        if ($month === null || ! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function isNoiseLine(string $line): bool
    {
        return (bool) preg_match('/^(?:YAYASAN\s+PENDIDIKAN|UNIVERSITAS\s+IBNU\s+SINA|Jalan\s+Teuku\s+Umar|Email\s*:|Lampiran\s*:|Nomor\s*:|Tentang\s*:|TAHUN\s+AKADEMIK|Ditetapkan\s+di|Pada\s+tanggal|Rektor,|Dr\.\s*Ir\.\s*Larisang|NIP\.|Tembusan|Arsip|Memperhatikan\s*:|Menimbang\s*:|Mengingat\s*:|MEMUTUSKAN|Menetapkan\s*:|Pertama\s*:|Kedua\s*:|Ketiga\s*:)/i', $line);
    }

    private function extractPdfText(string $absolutePath): string
    {
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            try {
                $parser = new \Smalot\PdfParser\Parser;
                $pdf = $parser->parseFile($absolutePath);
                $text = trim((string) $pdf->getText());
                if ($text !== '') {
                    return $text;
                }
            } catch (Throwable $e) {
                Log::warning('KalenderAkademikImportService smalot fallback: '.$e->getMessage());
            }
        }

        return app(KartuKeluargaPdfParserService::class)->extractTextFromPdf($absolutePath);
    }

    private function parseExcelDate(mixed $val): ?string
    {
        if ($val === null || trim((string) $val) === '') {
            return null;
        }
        if (is_numeric($val)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val))->toDateString();
            } catch (Throwable) {
                return null;
            }
        }

        $str = trim((string) $val);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $str)->toDateString();
            } catch (Throwable) {
                continue;
            }
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $candidates
     */
    private function findCol(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $c) {
            foreach ($headers as $idx => $h) {
                if ($h === $c || str_contains($h, $c)) {
                    return $idx;
                }
            }
        }

        return null;
    }
}
