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
        'nidn' => 'NIDN',
        'nuptk' => 'NUPTK',
        'nama' => 'Nama Pegawai',
        'unit_kerja_kode' => 'Unit Kerja',
        'status_aktif_kode' => 'Status',
        'jenis_kelamin' => 'Jenis Kelamin (L/P)',
        'agama_kode' => 'Agama',
        'tanggal_lahir' => 'Tanggal Lahir (YYYY-MM-DD)',
        'hubungan_kerja_kode' => 'Hubungan Kerja',
        'klasifikasi_sdm_kode' => 'Jabatan Akademik',
    ];

    /**
     * @var array<string, string>
     */
    private const IDENTIFIER_FIELDS = [
        'nip' => 'NIP',
        'nidn' => 'NIDN',
        'nuptk' => 'NUPTK',
    ];

    /**
     * @var array<string, array{model: class-string<Model>, id_field: string, label: string}>
     */
    private const REFERENCE_FIELDS = [
        'agama_kode' => [
            'model' => Agama::class,
            'id_field' => 'agama_id',
            'label' => 'Agama',
        ],
        'unit_kerja_kode' => [
            'model' => UnitKerja::class,
            'id_field' => 'unit_kerja_id',
            'label' => 'Unit Kerja',
        ],
        'status_aktif_kode' => [
            'model' => StatusAktif::class,
            'id_field' => 'status_aktif_id',
            'label' => 'Status',
        ],
        'hubungan_kerja_kode' => [
            'model' => HubunganKerja::class,
            'id_field' => 'hubungan_kerja_id',
            'label' => 'Hubungan Kerja',
        ],
        'klasifikasi_sdm_kode' => [
            'model' => KlasifikasiSdm::class,
            'id_field' => 'klasifikasi_sdm_id',
            'label' => 'Jabatan Akademik',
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
        $identifiers = [];

        foreach (array_keys(self::IDENTIFIER_FIELDS) as $field) {
            $identifiers[$field] = array_values(array_filter(
                array_column($rows, $field),
                static fn (?string $value): bool => $value !== null,
            ));
        }

        $records = $this->recordsForInsert($rows);

        DB::transaction(function () use ($identifiers, $records, $rows): void {
            $existingIdentifiers = [];

            foreach ($identifiers as $field => $values) {
                $existingIdentifiers[$field] = $this->findExistingIdentifiers($field, $values, true);
            }

            $errors = [];

            foreach ($rows as $row) {
                foreach (self::IDENTIFIER_FIELDS as $field => $label) {
                    $value = $row[$field];

                    if ($value !== null && isset($existingIdentifiers[$field][$value])) {
                        $errors[] = "Baris {$row['row_number']}: {$label} {$value} sudah terdaftar.";
                    }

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
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:K1');
        $sheet->getStyle('A:C')->getNumberFormat()->setFormatCode('@');

        foreach ([
            'A' => 20,
            'B' => 20,
            'C' => 20,
            'D' => 32,
            'E' => 30,
            'F' => 20,
            'G' => 24,
            'H' => 20,
            'I' => 28,
            'J' => 28,
            'K' => 30,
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
     *     nidn: ?string,
     *     nuptk: ?string,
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
        $nama = $this->requiredText($values['nama'], 150, 'Nama Pegawai');
        $jenisKelamin = mb_strtoupper($this->requiredText($values['jenis_kelamin'], 1, 'Jenis Kelamin'));

        if (! in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Jenis Kelamin harus diisi L atau P.');
        }

        return [
            'row_number' => $rowNumber,
            'nip' => $nip,
            'nidn' => $this->optionalText($values['nidn'], 30, 'NIDN'),
            'nuptk' => $this->optionalText($values['nuptk'], 30, 'NUPTK'),
            'nama' => $nama,
            'jenis_kelamin' => $jenisKelamin,
            'agama_kode' => $this->requiredCode($values['agama_kode'], 'Agama'),
            'tanggal_lahir' => $values['tanggal_lahir'],
            'unit_kerja_kode' => $this->requiredCode($values['unit_kerja_kode'], 'Unit Kerja'),
            'status_aktif_kode' => $this->requiredCode($values['status_aktif_kode'], 'Status'),
            'hubungan_kerja_kode' => $this->requiredCode($values['hubungan_kerja_kode'], 'Hubungan Kerja'),
            'klasifikasi_sdm_kode' => $this->requiredCode($values['klasifikasi_sdm_kode'], 'Jabatan Akademik'),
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

    private function optionalText(string $value, int $maximumLength, string $label): ?string
    {
        if ($value === '') {
            return null;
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
     *     nidn: ?string,
     *     nuptk: ?string,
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
     *     nidn: ?string,
     *     nuptk: ?string,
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
            $values = array_values(array_unique(array_column($rows, $field)));
            $referenceMaps[$field] = $this->idsByCodeOrName($definition['model'], $values);
        }

        $resolvedRows = [];
        $seenIdentifiers = array_fill_keys(array_keys(self::IDENTIFIER_FIELDS), []);
        $errors = [];

        foreach ($rows as $row) {
            $hasDuplicateIdentifier = false;

            foreach (self::IDENTIFIER_FIELDS as $field => $label) {
                $value = $row[$field];

                if ($value === null) {
                    continue;
                }

                if (isset($seenIdentifiers[$field][$value])) {
                    $errors[] = "Baris {$row['row_number']}: {$label} {$value} duplikat di dalam file.";
                    $hasDuplicateIdentifier = true;
                } else {
                    $seenIdentifiers[$field][$value] = true;
                }

                if (count($errors) >= self::MAX_ERRORS) {
                    break;
                }
            }

            if ($hasDuplicateIdentifier || count($errors) >= self::MAX_ERRORS) {
                break;
            }

            $hasMissingReference = false;

            foreach (self::REFERENCE_FIELDS as $field => $definition) {
                $code = $row[$field];
                $id = $referenceMaps[$field][mb_strtoupper($code)] ?? null;

                if ($id === null) {
                    $errors[] = "Baris {$row['row_number']}: {$definition['label']} {$code} tidak ditemukan atau namanya tidak unik; gunakan kode pada sheet Referensi.";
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
     * @param  list<string>  $values
     * @return array<string, int>
     */
    private function idsByCodeOrName(string $modelClass, array $values): array
    {
        $requestedValues = array_fill_keys(array_map(
            static fn (string $value): string => mb_strtoupper($value),
            $values,
        ), true);
        $idsByCode = [];
        $idsByName = [];
        $ambiguousNames = [];

        foreach ($modelClass::query()->get(['id', 'kode', 'nama']) as $reference) {
            $id = (int) $reference->id;
            $normalizedCode = mb_strtoupper((string) $reference->kode);
            $normalizedName = mb_strtoupper((string) $reference->nama);

            if (isset($requestedValues[$normalizedCode])) {
                $idsByCode[$normalizedCode] = $id;
            }

            if (! isset($requestedValues[$normalizedName]) || isset($ambiguousNames[$normalizedName])) {
                continue;
            }

            if (isset($idsByName[$normalizedName]) && $idsByName[$normalizedName] !== $id) {
                unset($idsByName[$normalizedName]);
                $ambiguousNames[$normalizedName] = true;

                continue;
            }

            $idsByName[$normalizedName] = $id;
        }

        return array_replace($idsByName, $idsByCode);
    }

    /**
     * @param  list<string>  $values
     * @return array<string, true>
     */
    private function findExistingIdentifiers(string $field, array $values, bool $lockForUpdate): array
    {
        $existingIdentifiers = [];

        foreach (array_chunk(array_values(array_unique($values)), self::BATCH_SIZE) as $valueBatch) {
            $query = Pegawai::query()->whereIn($field, $valueBatch);

            if ($lockForUpdate) {
                $query->lockForUpdate();
            }

            foreach ($query->pluck($field) as $value) {
                $existingIdentifiers[(string) $value] = true;
            }
        }

        return $existingIdentifiers;
    }

    /**
     * @param  list<array{
     *     row_number: int,
     *     nip: string,
     *     nidn: ?string,
     *     nuptk: ?string,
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
            'nidn' => $row['nidn'],
            'nuptk' => $row['nuptk'],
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
