<?php

namespace App\Services;

use App\Models\JatahCuti;
use App\Models\Pegawai;
use App\Models\PeriodeCuti;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JatahCutiImportService
{
    private const REQUIRED_HEADERS = [
        'periode cuti',
        'nip',
        'jumlah cuti',
    ];

    /**
     * @return array{processed: int}
     */
    public function import(UploadedFile $file, int $jenisCutiId): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $workbook = $reader->load($file->getRealPath());
        } catch (ReaderException|SpreadsheetException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file sesuai template impor sisa cuti.',
            ]);
        }

        try {
            $sheet = $workbook->getSheetByName('Format Isian') ?? $workbook->getSheet(0);
            $columns = $this->findColumns($sheet);
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow > 10001) {
                throw ValidationException::withMessages([
                    'file' => 'File maksimal berisi 10.000 baris data.',
                ]);
            }

            $rows = [];
            $errors = [];

            for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
                try {
                    $row = $this->readRow($sheet, $columns, $rowNumber);
                    if ($row !== null) {
                        $rows[] = $row;
                    }
                } catch (InvalidArgumentException $exception) {
                    $errors[] = "Baris {$rowNumber}: {$exception->getMessage()}";
                    if (count($errors) >= 20) {
                        break;
                    }
                }
            }
        } finally {
            $workbook->disconnectWorksheets();
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => 'Impor dibatalkan karena ada data yang tidak valid. '.implode(' ', $errors),
            ]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi data jatah cuti untuk diimpor.',
            ]);
        }

        $periodCodes = array_values(array_unique(array_column($rows, 'periode_code')));
        $nips = array_values(array_unique(array_column($rows, 'nip')));
        $periodIds = PeriodeCuti::query()
            ->whereIn('kode', $periodCodes)
            ->pluck('id', 'kode')
            ->all();
        $pegawaiIds = Pegawai::query()
            ->whereIn('nip', $nips)
            ->pluck('id', 'nip')
            ->all();

        $records = [];
        $errors = [];
        $seenRows = [];

        foreach ($rows as $row) {
            $periodId = $periodIds[$row['periode_code']] ?? null;
            $pegawaiId = $pegawaiIds[$row['nip']] ?? null;

            if ($periodId === null) {
                $errors[] = "Baris {$row['row_number']}: kode periode {$row['periode_code']} tidak ditemukan.";
            }

            if ($pegawaiId === null) {
                $errors[] = "Baris {$row['row_number']}: NIP {$row['nip']} tidak ditemukan.";
            }

            if ($periodId === null || $pegawaiId === null) {
                if (count($errors) >= 20) {
                    break;
                }

                continue;
            }

            $uniqueKey = "{$pegawaiId}:{$periodId}:{$jenisCutiId}";
            if (isset($seenRows[$uniqueKey])) {
                $errors[] = "Baris {$row['row_number']}: kombinasi periode dan NIP duplikat di dalam file.";
                if (count($errors) >= 20) {
                    break;
                }

                continue;
            }
            $seenRows[$uniqueKey] = true;

            $records[] = [
                'pegawai_id' => $pegawaiId,
                'periode_cuti_id' => $periodId,
                'jenis_cuti_id' => $jenisCutiId,
                'jumlah_cuti' => $row['jumlah_cuti'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => 'Impor dibatalkan karena ada data yang tidak valid. '.implode(' ', $errors),
            ]);
        }

        DB::transaction(function () use ($records): void {
            foreach (array_chunk($records, 500) as $batch) {
                JatahCuti::upsert(
                    $batch,
                    ['pegawai_id', 'periode_cuti_id', 'jenis_cuti_id'],
                    ['jumlah_cuti', 'updated_at'],
                );
            }
        });

        return ['processed' => count($records)];
    }

    /**
     * @return array<string, int>
     */
    private function findColumns(Worksheet $sheet): array
    {
        $columns = [];
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($index = 1; $index <= $highestColumn; $index++) {
            $column = Coordinate::stringFromColumnIndex($index);
            $header = mb_strtolower(trim((string) $sheet->getCell($column.'1')->getFormattedValue()));
            if ($header !== '') {
                $columns[$header] = $index;
            }
        }

        $missing = array_diff(self::REQUIRED_HEADERS, array_keys($columns));
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak sesuai. Kolom wajib: '.implode(', ', self::REQUIRED_HEADERS).'.',
            ]);
        }

        return [
            'periode cuti' => $columns['periode cuti'],
            'nip' => $columns['nip'],
            'jumlah cuti' => $columns['jumlah cuti'],
        ];
    }

    /**
     * @param  array<string, int>  $columns
     * @return array{row_number: int, periode_code: string, nip: string, jumlah_cuti: string}|null
     */
    private function readRow(Worksheet $sheet, array $columns, int $rowNumber): ?array
    {
        $values = [];
        foreach ($columns as $header => $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $cell = $sheet->getCell($column.$rowNumber);
            $raw = $cell->getValue();

            if (is_string($raw) && str_starts_with(ltrim($raw), '=')) {
                throw new InvalidArgumentException('formula Excel tidak diperbolehkan.');
            }

            $values[$header] = trim((string) $cell->getFormattedValue());
        }

        if ($values['periode cuti'] === '' && $values['nip'] === '' && $values['jumlah cuti'] === '') {
            return null;
        }

        $periodeCode = mb_strtoupper($values['periode cuti']);
        $nip = $values['nip'];
        if ($periodeCode === '') {
            throw new InvalidArgumentException('Periode Cuti wajib diisi.');
        }
        if (mb_strlen($periodeCode) > 20) {
            throw new InvalidArgumentException('Kode Periode Cuti maksimal 20 karakter.');
        }
        if ($nip === '') {
            throw new InvalidArgumentException('NIP wajib diisi.');
        }
        if (mb_strlen($nip) > 30) {
            throw new InvalidArgumentException('NIP maksimal 30 karakter.');
        }

        $quantity = str_replace(',', '.', $values['jumlah cuti']);
        if ($quantity === '' || ! is_numeric($quantity)) {
            throw new InvalidArgumentException('Jumlah Cuti harus berupa angka.');
        }

        $quantityValue = (float) $quantity;
        if ($quantityValue < 0 || $quantityValue > 99999.99) {
            throw new InvalidArgumentException('Jumlah Cuti harus berada di antara 0 dan 99.999,99.');
        }
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $quantity) !== 1) {
            throw new InvalidArgumentException('Jumlah Cuti maksimal memiliki dua angka desimal.');
        }

        return [
            'row_number' => $rowNumber,
            'periode_code' => $periodeCode,
            'nip' => $nip,
            'jumlah_cuti' => number_format($quantityValue, 2, '.', ''),
        ];
    }
}
