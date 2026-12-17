<?php

namespace App\Services;

use App\Models\Pegawai;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PresensiMesinImportService
{
    private const HEADERS = [
        'cloud id' => 'cloud_id',
        'id' => 'finger_id',
        'nama' => 'nama_pegawai',
        'tanggal absensi' => 'tanggal_absensi',
        'jam absensi' => 'jam_absensi',
        'verifikasi' => 'verifikasi',
        'tipe absensi' => 'tipe_absensi',
        'jabatan' => 'jabatan',
        'kantor' => 'kantor',
    ];

    private const REQUIRED_HEADERS = [
        'id',
        'nama',
        'tanggal absensi',
        'jam absensi',
    ];

    public function import(UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
            $workbook = $reader->load($file->getRealPath());
        } catch (ReaderException|SpreadsheetException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file .xlsx berasal dari mesin finger.',
            ]);
        }

        $sheet = $workbook->getSheet(0);
        $columns = $this->findColumns($sheet);
        $highestRow = $sheet->getHighestDataRow();

        if ($highestRow > 10001) {
            throw ValidationException::withMessages([
                'file' => 'File maksimal berisi 10.000 baris data.',
            ]);
        }

        $records = [];
        $errors = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            try {
                $record = $this->readRecord($sheet, $columns, $row);
                if ($record === null) {
                    continue;
                }

                $record['source_hash'] = hash('sha256', json_encode(
                    $record,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
                ));
                $record['created_at'] = now();
                $record['updated_at'] = now();
                $records[] = $record;
            } catch (InvalidArgumentException $exception) {
                $errors[] = "Baris {$row}: {$exception->getMessage()}";
                if (\count($errors) >= 20) {
                    break;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'file' => 'Impor dibatalkan karena ada data yang tidak valid. '.implode(' ', $errors),
            ]);
        }

        if ($records === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi baris presensi untuk diimpor.',
            ]);
        }

        $pegawaiIds = collect($records)
            ->pluck('finger_id')
            ->filter(fn (string $fingerId): bool => filter_var($fingerId, FILTER_VALIDATE_INT) !== false)
            ->map(fn (string $fingerId): int => (int) $fingerId)
            ->unique()
            ->values();
        $pegawaiIdMap = $pegawaiIds->isEmpty()
            ? []
            : Pegawai::query()->whereIn('id', $pegawaiIds)->pluck('id', 'id')->all();

        foreach ($records as &$record) {
            $record['pegawai_id'] = $pegawaiIdMap[(int) $record['finger_id']] ?? null;
        }
        unset($record);

        $imported = 0;
        DB::transaction(function () use ($records, &$imported): void {
            foreach (array_chunk($records, 500) as $batch) {
                $imported += DB::table('presensi_mesins')->insertOrIgnore($batch);
            }
        });

        return [
            'total' => \count($records),
            'imported' => $imported,
            'duplicates' => \count($records) - $imported,
        ];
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
                'file' => 'Header Excel tidak sesuai. Kolom yang wajib ada: '.implode(', ', self::REQUIRED_HEADERS).'.',
            ]);
        }

        $mappedColumns = [];
        foreach (self::HEADERS as $header => $field) {
            $mappedColumns[$field] = $columns[$header] ?? null;
        }

        return $mappedColumns;
    }

    /**
     * @param  array<string, int|null>  $columns
     * @return array<string, string|null>|null
     */
    private function readRecord(Worksheet $sheet, array $columns, int $row): ?array
    {
        $values = [];
        foreach ($columns as $field => $columnIndex) {
            if ($columnIndex === null) {
                $values[$field] = '';

                continue;
            }

            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $cell = $sheet->getCell($column.$row);
            $raw = $cell->getValue();

            if (\is_string($raw) && str_starts_with(ltrim($raw), '=')) {
                throw new InvalidArgumentException('nilai formula tidak diperbolehkan.');
            }

            $values[$field] = trim((string) $cell->getFormattedValue());
        }

        if (\count(array_filter($values, fn (string $value): bool => $value !== '')) === 0) {
            return null;
        }

        $values['cloud_id'] = $this->optionalText($values['cloud_id'], 64, 'Cloud ID');
        $values['finger_id'] = $this->requiredText($values['finger_id'], 64, 'ID');
        $values['nama_pegawai'] = $this->requiredText($values['nama_pegawai'], 150, 'Nama');
        $values['verifikasi'] = $this->optionalText($values['verifikasi'], 50, 'Verifikasi');
        $values['tipe_absensi'] = $this->optionalText($values['tipe_absensi'], 100, 'Tipe Absensi');
        $values['jabatan'] = $this->optionalText($values['jabatan'], 150, 'Jabatan');
        $values['kantor'] = $this->optionalText($values['kantor'], 150, 'Kantor');

        $cloudId = $values['cloud_id'];

        return [
            'cloud_id' => $cloudId,
            'finger_id' => $values['finger_id'],
            'nama_pegawai' => $values['nama_pegawai'],
            'tanggal_absensi' => $this->readDate($sheet, $columns['tanggal_absensi'], $row),
            'jam_absensi' => $this->readTime($sheet, $columns['jam_absensi'], $row),
            'verifikasi' => $values['verifikasi'],
            'tipe_absensi' => $values['tipe_absensi'],
            'jabatan' => $values['jabatan'],
            'kantor' => $values['kantor'],
        ];
    }

    private function requiredText(string $value, int $maxLength, string $label): string
    {
        if ($value === '') {
            throw new InvalidArgumentException("{$label} wajib diisi.");
        }

        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException("{$label} melebihi {$maxLength} karakter.");
        }

        return $value;
    }

    private function optionalText(string $value, int $maxLength, string $label): ?string
    {
        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException("{$label} melebihi {$maxLength} karakter.");
        }

        return $value;
    }

    private function readDate(Worksheet $sheet, int $columnIndex, int $row): string
    {
        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($columnIndex).$row);
        $value = $cell->getValue();

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $text = trim((string) $cell->getFormattedValue());
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $text);
            if ($date !== false && DateTimeImmutable::getLastErrors() === false) {
                return $date->format('Y-m-d');
            }
        }

        throw new InvalidArgumentException('Tanggal Absensi tidak valid.');
    }

    private function readTime(Worksheet $sheet, int $columnIndex, int $row): string
    {
        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($columnIndex).$row);
        $value = $cell->getValue();

        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('H:i:s');
        }

        $text = trim((string) $cell->getFormattedValue());
        foreach (['H:i', 'H:i:s', 'g:i A', 'g:i:s A'] as $format) {
            $time = DateTimeImmutable::createFromFormat('!'.$format, $text);
            if ($time !== false && DateTimeImmutable::getLastErrors() === false) {
                return $time->format('H:i:s');
            }
        }

        throw new InvalidArgumentException('Jam Absensi tidak valid.');
    }
}
