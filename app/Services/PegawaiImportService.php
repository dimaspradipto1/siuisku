<?php

namespace App\Services;

use App\Models\Agama;
use App\Models\HubunganKerja;
use App\Models\KlasifikasiSdm;
use App\Models\Pegawai;
use App\Models\StatusAktif;
use App\Models\UnitKerja;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiImportService
{
    private const HEADERS = [
        'nip' => 'NIP',
        'nama' => 'Nama',
        'jenis_kelamin' => 'Jenis Kelamin (L/P)',
        'agama_kode' => 'Kode Agama',
        'tanggal_lahir' => 'Tanggal Lahir (YYYY-MM-DD)',
        'unit_kerja_kode' => 'Kode Unit Kerja',
        'status_aktif_kode' => 'Kode Status Aktif',
        'hubungan_kerja_kode' => 'Kode Hubungan Kerja',
        'klasifikasi_sdm_kode' => 'Kode Jabatan Akademik',
    ];

    /**
     * @var array<string, array{model: class-string<Model>, id_field: string, label: string}>
     */
    private const REFERENCE_FIELDS = [
        'agama_kode' => [
            'model' => Agama::class,
            'id_field' => 'agama_id',
            'label' => 'Kode Agama',
        ],
        'unit_kerja_kode' => [
            'model' => UnitKerja::class,
            'id_field' => 'unit_kerja_id',
            'label' => 'Kode Unit Kerja',
        ],
        'status_aktif_kode' => [
            'model' => StatusAktif::class,
            'id_field' => 'status_aktif_id',
            'label' => 'Kode Status Aktif',
        ],
        'hubungan_kerja_kode' => [
            'model' => HubunganKerja::class,
            'id_field' => 'hubungan_kerja_id',
            'label' => 'Kode Hubungan Kerja',
        ],
        'klasifikasi_sdm_kode' => [
            'model' => KlasifikasiSdm::class,
            'id_field' => 'klasifikasi_sdm_id',
            'label' => 'Kode Jabatan Akademik',
        ],
    ];

    private const MAX_DATA_ROWS = 10000;

    private const MAX_ERRORS = 20;

    private const BATCH_SIZE = 500;

    /**
     * @return array{total: int, imported: int}
     */
    public function import(UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $workbook = $reader->load($file->getRealPath());
        } catch (ReaderException|SpreadsheetException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file .xlsx sesuai template impor pegawai.',
            ]);
        }

        try {
            $sheet = $workbook->getSheetByName('Format Isian') ?? $workbook->getSheet(0);
            $columns = $this->findColumns($sheet);
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow > self::MAX_DATA_ROWS + 1) {
                throw ValidationException::withMessages([
                    'file' => 'File maksimal berisi '.number_format(self::MAX_DATA_ROWS, 0, ',', '.').' baris data.',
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

                    if (count($errors) >= self::MAX_ERRORS) {
                        break;
                    }
                }
            }
        } finally {
            $workbook->disconnectWorksheets();
        }

        if ($errors !== []) {
            $this->throwImportErrors($errors);
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi data pegawai untuk diimpor.',
            ]);
        }

        $rows = $this->resolveReferenceCodes($rows);
        $nips = array_column($rows, 'nip');
        $records = $this->recordsForInsert($rows);

        DB::transaction(function () use ($nips, $records, $rows): void {
            $existingNips = $this->findExistingNips($nips, true);
            $errors = [];

            foreach ($rows as $row) {
                if (isset($existingNips[$row['nip']])) {
                    $errors[] = "Baris {$row['row_number']}: NIP {$row['nip']} sudah terdaftar.";

                    if (count($errors) >= self::MAX_ERRORS) {
                        break;
                    }
                }
            }

            if ($errors !== []) {
                $this->throwImportErrors($errors);
            }

            foreach (array_chunk($records, self::BATCH_SIZE) as $batch) {
                Pegawai::query()->insert($batch);
            }
        });

        return [
            'total' => count($rows),
            'imported' => count($records),
        ];
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');
        $sheet->fromArray([array_values(self::HEADERS)], null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I1');

        foreach ([
            'A' => 20,
            'B' => 30,
            'C' => 24,
            'D' => 18,
            'E' => 28,
            'F' => 24,
            'G' => 24,
            'H' => 28,
            'I' => 30,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $referenceLists = [
            'Agama' => Agama::query()->orderBy('kode')->get(['kode', 'nama']),
            'Unit Kerja' => UnitKerja::query()->orderBy('kode')->get(['kode', 'nama']),
            'Status Aktif' => StatusAktif::query()->orderBy('kode')->get(['kode', 'nama']),
            'Hubungan Kerja' => HubunganKerja::query()->orderBy('kode')->get(['kode', 'nama']),
            'Jabatan Akademik' => KlasifikasiSdm::query()->orderBy('kode')->get(['kode', 'nama']),
        ];

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $referenceHeaders = [];
        foreach (array_keys($referenceLists) as $referenceName) {
            $referenceHeaders[] = "{$referenceName} - Kode";
            $referenceHeaders[] = "{$referenceName} - Nama";
        }

        $referenceSheet->fromArray([$referenceHeaders], null, 'A1');
        $referenceSheet->getStyle('A1:J1')->getFont()->setBold(true);
        $referenceSheet->freezePane('A2');
        $referenceSheet->setAutoFilter('A1:J1');

        $highestReferenceCount = max(array_map(
            static fn ($references): int => $references->count(),
            $referenceLists,
        ));

        for ($rowOffset = 0; $rowOffset < $highestReferenceCount; $rowOffset++) {
            $rowNumber = $rowOffset + 2;
            $referenceColumn = 1;

            foreach ($referenceLists as $references) {
                $reference = $references->get($rowOffset);

                if ($reference !== null) {
                    $referenceSheet->setCellValueExplicit(
                        Coordinate::stringFromColumnIndex($referenceColumn).$rowNumber,
                        (string) $reference->kode,
                        DataType::TYPE_STRING,
                    );
                    $referenceSheet->setCellValueExplicit(
                        Coordinate::stringFromColumnIndex($referenceColumn + 1).$rowNumber,
                        (string) $reference->nama,
                        DataType::TYPE_STRING,
                    );
                }

                $referenceColumn += 2;
            }
        }

        for ($columnIndex = 1; $columnIndex <= count($referenceHeaders); $columnIndex++) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $referenceSheet->getColumnDimension($column)->setWidth($columnIndex % 2 === 1 ? 22 : 36);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            static function () use ($writer, $spreadsheet): void {
                try {
                    $writer->save('php://output');
                } finally {
                    $spreadsheet->disconnectWorksheets();
                }
            },
            'template-import-pegawai.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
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

        $requiredHeaders = array_map(
            static fn (string $header): string => mb_strtolower($header),
            array_values(self::HEADERS),
        );
        $missingHeaders = array_diff($requiredHeaders, array_keys($columns));

        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak sesuai template. Kolom wajib: '.implode(', ', array_values(self::HEADERS)).'.',
            ]);
        }

        $mappedColumns = [];

        foreach (self::HEADERS as $field => $header) {
            $mappedColumns[$field] = $columns[mb_strtolower($header)];
        }

        return $mappedColumns;
    }

    /**
     * @param  array<string, int>  $columns
     * @return array{
     *     row_number: int,
     *     nip: string,
     *     nama: string,
     *     jenis_kelamin: string,
     *     agama_kode: string,
     *     tanggal_lahir: string,
     *     unit_kerja_kode: string,
     *     status_aktif_kode: string,
     *     hubungan_kerja_kode: string,
     *     klasifikasi_sdm_kode: string
     * }|null
     */
    private function readRow(Worksheet $sheet, array $columns, int $rowNumber): ?array
    {
        $hasValue = false;

        foreach ($columns as $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $cell = $sheet->getCell($column.$rowNumber);
            $rawValue = $cell->getValue();

            if (is_string($rawValue) && str_starts_with(ltrim($rawValue), '=')) {
                throw new InvalidArgumentException('formula Excel tidak diperbolehkan.');
            }

            if ($rawValue !== null && $rawValue !== '') {
                $hasValue = true;
            }
        }

        if (! $hasValue) {
            return null;
        }

        $values = [];

        foreach ($columns as $field => $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $cell = $sheet->getCell($column.$rowNumber);
            $values[$field] = $field === 'tanggal_lahir'
                ? $this->readBirthDate($cell)
                : trim((string) $cell->getFormattedValue());
        }

        $nip = $this->requiredText($values['nip'], 30, 'NIP');
        $nama = $this->requiredText($values['nama'], 150, 'Nama');
        $jenisKelamin = mb_strtoupper($this->requiredText($values['jenis_kelamin'], 1, 'Jenis Kelamin'));

        if (! in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Jenis Kelamin harus diisi L atau P.');
        }

        return [
            'row_number' => $rowNumber,
            'nip' => $nip,
            'nama' => $nama,
            'jenis_kelamin' => $jenisKelamin,
            'agama_kode' => $this->requiredCode($values['agama_kode'], 'Kode Agama'),
            'tanggal_lahir' => $values['tanggal_lahir'],
            'unit_kerja_kode' => $this->requiredCode($values['unit_kerja_kode'], 'Kode Unit Kerja'),
            'status_aktif_kode' => $this->requiredCode($values['status_aktif_kode'], 'Kode Status Aktif'),
            'hubungan_kerja_kode' => $this->requiredCode($values['hubungan_kerja_kode'], 'Kode Hubungan Kerja'),
            'klasifikasi_sdm_kode' => $this->requiredCode($values['klasifikasi_sdm_kode'], 'Kode Jabatan Akademik'),
        ];
    }

    private function readBirthDate(Cell $cell): string
    {
        $rawValue = $cell->getValue();

        if ($rawValue === null || $rawValue === '') {
            throw new InvalidArgumentException('Tanggal Lahir wajib diisi.');
        }

        if ($rawValue instanceof DateTimeInterface) {
            $date = $rawValue->format('Y-m-d');
        } elseif (is_int($rawValue) || is_float($rawValue)) {
            try {
                $date = Date::excelToDateTimeObject((float) $rawValue)->format('Y-m-d');
            } catch (SpreadsheetException $exception) {
                throw new InvalidArgumentException('Tanggal Lahir harus format YYYY-MM-DD dan valid.', previous: $exception);
            }
        } else {
            $value = trim((string) $cell->getFormattedValue());
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $dateErrors = DateTimeImmutable::getLastErrors();

            if (
                $parsedDate === false
                || $parsedDate->format('Y-m-d') !== $value
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                throw new InvalidArgumentException('Tanggal Lahir harus format YYYY-MM-DD dan valid.');
            }

            $date = $parsedDate->format('Y-m-d');
        }

        if ($date > now()->toDateString()) {
            throw new InvalidArgumentException('Tanggal Lahir tidak boleh melebihi hari ini.');
        }

        return $date;
    }

    private function requiredText(string $value, int $maximumLength, string $label): string
    {
        if ($value === '') {
            throw new InvalidArgumentException("{$label} wajib diisi.");
        }

        if (mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException("{$label} maksimal {$maximumLength} karakter.");
        }

        return $value;
    }

    private function requiredCode(string $value, string $label): string
    {
        return mb_strtoupper($this->requiredText($value, 50, $label));
    }

    /**
     * @param  list<array{
     *     row_number: int,
     *     nip: string,
     *     nama: string,
     *     jenis_kelamin: string,
     *     agama_kode: string,
     *     tanggal_lahir: string,
     *     unit_kerja_kode: string,
     *     status_aktif_kode: string,
     *     hubungan_kerja_kode: string,
     *     klasifikasi_sdm_kode: string
     * }>  $rows
     * @return list<array{
     *     row_number: int,
     *     nip: string,
     *     nama: string,
     *     jenis_kelamin: string,
     *     agama_kode: string,
     *     tanggal_lahir: string,
     *     unit_kerja_kode: string,
     *     status_aktif_kode: string,
     *     hubungan_kerja_kode: string,
     *     klasifikasi_sdm_kode: string,
     *     agama_id?: int,
     *     unit_kerja_id?: int,
     *     status_aktif_id?: int,
     *     hubungan_kerja_id?: int,
     *     klasifikasi_sdm_id?: int
     * }>
     */
    private function resolveReferenceCodes(array $rows): array
    {
        $referenceMaps = [];

        foreach (self::REFERENCE_FIELDS as $field => $definition) {
            $codes = array_values(array_unique(array_column($rows, $field)));
            $referenceMaps[$field] = $this->idsByCode($definition['model'], $codes);
        }

        $resolvedRows = [];
        $seenNips = [];
        $errors = [];

        foreach ($rows as $row) {
            if (isset($seenNips[$row['nip']])) {
                $errors[] = "Baris {$row['row_number']}: NIP {$row['nip']} duplikat di dalam file.";

                if (count($errors) >= self::MAX_ERRORS) {
                    break;
                }

                continue;
            }

            $seenNips[$row['nip']] = true;
            $hasMissingReference = false;

            foreach (self::REFERENCE_FIELDS as $field => $definition) {
                $code = $row[$field];
                $id = $referenceMaps[$field][mb_strtoupper($code)] ?? null;

                if ($id === null) {
                    $errors[] = "Baris {$row['row_number']}: {$definition['label']} {$code} tidak ditemukan.";
                    $hasMissingReference = true;

                    if (count($errors) >= self::MAX_ERRORS) {
                        break;
                    }

                    continue;
                }

                $row[$definition['id_field']] = $id;
            }

            if (! $hasMissingReference) {
                $resolvedRows[] = $row;
            }

            if (count($errors) >= self::MAX_ERRORS) {
                break;
            }
        }

        if ($errors !== []) {
            $this->throwImportErrors($errors);
        }

        return $resolvedRows;
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<string>  $codes
     * @return array<string, int>
     */
    private function idsByCode(string $modelClass, array $codes): array
    {
        $idsByCode = [];

        foreach (array_chunk($codes, self::BATCH_SIZE) as $codeBatch) {
            foreach ($modelClass::query()->whereIn('kode', $codeBatch)->get(['id', 'kode']) as $reference) {
                $idsByCode[mb_strtoupper((string) $reference->kode)] = (int) $reference->id;
            }
        }

        return $idsByCode;
    }

    /**
     * @param  list<string>  $nips
     * @return array<string, true>
     */
    private function findExistingNips(array $nips, bool $lockForUpdate): array
    {
        $existingNips = [];

        foreach (array_chunk(array_values(array_unique($nips)), self::BATCH_SIZE) as $nipBatch) {
            $query = Pegawai::query()->whereIn('nip', $nipBatch);

            if ($lockForUpdate) {
                $query->lockForUpdate();
            }

            foreach ($query->pluck('nip') as $nip) {
                $existingNips[(string) $nip] = true;
            }
        }

        return $existingNips;
    }

    /**
     * @param  list<array{
     *     row_number: int,
     *     nip: string,
     *     nama: string,
     *     jenis_kelamin: string,
     *     agama_kode: string,
     *     tanggal_lahir: string,
     *     unit_kerja_kode: string,
     *     status_aktif_kode: string,
     *     hubungan_kerja_kode: string,
     *     klasifikasi_sdm_kode: string,
     *     agama_id: int,
     *     unit_kerja_id: int,
     *     status_aktif_id: int,
     *     hubungan_kerja_id: int,
     *     klasifikasi_sdm_id: int
     * }>  $rows
     * @return list<array<string, mixed>>
     */
    private function recordsForInsert(array $rows): array
    {
        $timestamp = now();

        return array_map(static fn (array $row): array => [
            'nip' => $row['nip'],
            'nama' => $row['nama'],
            'jenis_kelamin' => $row['jenis_kelamin'],
            'agama_id' => $row['agama_id'],
            'tanggal_lahir' => $row['tanggal_lahir'],
            'unit_kerja_id' => $row['unit_kerja_id'],
            'status_aktif_id' => $row['status_aktif_id'],
            'hubungan_kerja_id' => $row['hubungan_kerja_id'],
            'klasifikasi_sdm_id' => $row['klasifikasi_sdm_id'],
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ], $rows);
    }

    /**
     * @param  list<string>  $errors
     */
    private function throwImportErrors(array $errors): never
    {
        throw ValidationException::withMessages([
            'file' => 'Impor dibatalkan karena ada data yang tidak valid. '.implode(' ', $errors),
        ]);
    }
}
