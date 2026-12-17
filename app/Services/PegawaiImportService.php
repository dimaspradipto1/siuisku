<?php

namespace App\Services;

use App\Models\Agama;
use App\Models\Bank;
use App\Models\GolonganDarah;
use App\Models\HubunganKerja;
use App\Models\JabatanFungsional;
use App\Models\JabatanStruktural;
use App\Models\KlasifikasiSdm;
use App\Models\Pegawai;
use App\Models\StatusAktif;
use App\Models\StatusPernikahan;
use App\Models\Suku;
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
    /**
     * Core headers (columns A-K) kept in exact order for template consistency.
     *
     * @var array<string, string>
     */
    private const HEADERS = [
        'nip' => 'NUP',
        'nidn' => 'NIDN',
        'nuptk' => 'NUPTK',
        'nama' => 'Nama Pegawai',
        'unit_kerja_ref' => 'Unit Kerja',
        'status_aktif_ref' => 'Status',
        'jenis_kelamin' => 'Jenis Kelamin (L/P)',
        'agama_ref' => 'Agama',
        'tanggal_lahir' => 'Tanggal Lahir (YYYY-MM-DD)',
        'hubungan_kerja_ref' => 'Hubungan Kerja',
        'klasifikasi_sdm_ref' => 'Jabatan Akademik',
    ];

    /**
     * Optional extended employee profile headers (columns L-AD).
     *
     * @var array<string, string>
     */
    private const OPTIONAL_HEADERS = [
        'gelar_depan' => 'Gelar Depan',
        'gelar_belakang' => 'Gelar Belakang',
        'tempat_lahir' => 'Tempat Lahir',
        'status_pernikahan_ref' => 'Status Pernikahan',
        'jabatan_fungsional_ref' => 'Jabatan Fungsional',
        'jabatan_struktural_ref' => 'Jabatan Struktural',
        'email_perguruan_tinggi' => 'Email Perguruan Tinggi',
        'no_akun_finger' => 'No. Akun Finger',
        'no_hp_utama' => 'No. HP Utama',
        'email_pribadi' => 'Email Pribadi',
        'no_ktp' => 'No. KTP',
        'no_kk' => 'No. KK',
        'alamat_jalan' => 'Alamat Jalan',
        'npwp' => 'NPWP',
        'no_bpjs' => 'No. BPJS',
        'bank_ref' => 'Bank',
        'no_rekening' => 'No. Rekening',
        'suku_ref' => 'Suku',
        'golongan_darah_ref' => 'Golongan Darah',
    ];

    /**
     * Header aliases so both Nama-based headers and legacy Kode-based templates are accepted.
     *
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'nip' => ['NUP', 'NIP'],
        'nidn' => ['NIDN'],
        'nuptk' => ['NUPTK'],
        'nama' => ['Nama Pegawai', 'Nama Lengkap', 'Nama'],
        'unit_kerja_ref' => ['Unit Kerja', 'Nama Unit Kerja', 'Kode Unit Kerja'],
        'status_aktif_ref' => ['Status', 'Status Aktif', 'Nama Status Aktif', 'Kode Status Aktif'],
        'jenis_kelamin' => ['Jenis Kelamin (L/P)', 'Jenis Kelamin', 'L/P'],
        'agama_ref' => ['Agama', 'Nama Agama', 'Kode Agama'],
        'tanggal_lahir' => ['Tanggal Lahir (YYYY-MM-DD)', 'Tanggal Lahir'],
        'hubungan_kerja_ref' => ['Hubungan Kerja', 'Nama Hubungan Kerja', 'Kode Hubungan Kerja'],
        'klasifikasi_sdm_ref' => ['Jabatan Akademik', 'Nama Jabatan Akademik', 'Kode Jabatan Akademik', 'Klasifikasi SDM'],
        'gelar_depan' => ['Gelar Depan'],
        'gelar_belakang' => ['Gelar Belakang'],
        'tempat_lahir' => ['Tempat Lahir'],
        'status_pernikahan_ref' => ['Status Pernikahan', 'Nama Status Pernikahan', 'Kode Status Pernikahan'],
        'jabatan_fungsional_ref' => ['Jabatan Fungsional', 'Nama Jabatan Fungsional', 'Kode Jabatan Fungsional'],
        'jabatan_struktural_ref' => ['Jabatan Struktural', 'Nama Jabatan Struktural', 'Kode Jabatan Struktural'],
        'email_perguruan_tinggi' => ['Email Perguruan Tinggi', 'Email PT'],
        'no_akun_finger' => ['No. Akun Finger', 'No Akun Finger'],
        'no_hp_utama' => ['No. HP Utama', 'No HP Utama', 'No HP', 'No. HP'],
        'email_pribadi' => ['Email Pribadi', 'Email'],
        'no_ktp' => ['No. KTP', 'No KTP', 'NIK'],
        'no_kk' => ['No. KK', 'No KK'],
        'alamat_jalan' => ['Alamat Jalan', 'Alamat'],
        'npwp' => ['NPWP'],
        'no_bpjs' => ['No. BPJS', 'No BPJS'],
        'bank_ref' => ['Bank', 'Nama Bank', 'Kode Bank'],
        'no_rekening' => ['No. Rekening', 'No Rekening'],
        'suku_ref' => ['Suku', 'Nama Suku'],
        'golongan_darah_ref' => ['Golongan Darah'],
    ];

    /**
     * Required headers that must exist in any uploaded Excel file.
     *
     * @var list<string>
     */
    private const REQUIRED_HEADER_FIELDS = [
        'nama',
    ];

    /**
     * @var array<string, string>
     */
    private const IDENTIFIER_FIELDS = [
        'nip' => 'NUP',
        'nidn' => 'NIDN',
        'nuptk' => 'NUPTK',
    ];

    /**
     * @var array<string, array{model: class-string<Model>, id_field: string, label: string, required: bool, has_kode: bool}>
     */
    private const REFERENCE_FIELDS = [
        'agama_ref' => [
            'model' => Agama::class,
            'id_field' => 'agama_id',
            'label' => 'Agama',
            'required' => false,
            'has_kode' => true,
        ],
        'unit_kerja_ref' => [
            'model' => UnitKerja::class,
            'id_field' => 'unit_kerja_id',
            'label' => 'Unit Kerja',
            'required' => false,
            'has_kode' => true,
        ],
        'status_aktif_ref' => [
            'model' => StatusAktif::class,
            'id_field' => 'status_aktif_id',
            'label' => 'Status',
            'required' => false,
            'has_kode' => true,
        ],
        'hubungan_kerja_ref' => [
            'model' => HubunganKerja::class,
            'id_field' => 'hubungan_kerja_id',
            'label' => 'Hubungan Kerja',
            'required' => false,
            'has_kode' => true,
        ],
        'klasifikasi_sdm_ref' => [
            'model' => KlasifikasiSdm::class,
            'id_field' => 'klasifikasi_sdm_id',
            'label' => 'Jabatan Akademik',
            'required' => false,
            'has_kode' => true,
        ],
        'status_pernikahan_ref' => [
            'model' => StatusPernikahan::class,
            'id_field' => 'status_pernikahan_id',
            'label' => 'Status Pernikahan',
            'required' => false,
            'has_kode' => true,
        ],
        'jabatan_fungsional_ref' => [
            'model' => JabatanFungsional::class,
            'id_field' => 'jabatan_fungsional_id',
            'label' => 'Jabatan Fungsional',
            'required' => false,
            'has_kode' => true,
        ],
        'jabatan_struktural_ref' => [
            'model' => JabatanStruktural::class,
            'id_field' => 'jabatan_struktural_id',
            'label' => 'Jabatan Struktural',
            'required' => false,
            'has_kode' => true,
        ],
        'bank_ref' => [
            'model' => Bank::class,
            'id_field' => 'bank_id',
            'label' => 'Bank',
            'required' => false,
            'has_kode' => true,
        ],
        'suku_ref' => [
            'model' => Suku::class,
            'id_field' => 'suku_id',
            'label' => 'Suku',
            'required' => false,
            'has_kode' => false,
        ],
        'golongan_darah_ref' => [
            'model' => GolonganDarah::class,
            'id_field' => 'golongan_darah_id',
            'label' => 'Golongan Darah',
            'required' => false,
            'has_kode' => false,
        ],
    ];

    /**
     * Optional plain-text profile fields with max lengths.
     *
     * @var array<string, array{max: int, label: string}>
     */
    private const OPTIONAL_TEXT_FIELDS = [
        'gelar_depan' => ['max' => 50, 'label' => 'Gelar Depan'],
        'gelar_belakang' => ['max' => 100, 'label' => 'Gelar Belakang'],
        'tempat_lahir' => ['max' => 100, 'label' => 'Tempat Lahir'],
        'email_perguruan_tinggi' => ['max' => 150, 'label' => 'Email Perguruan Tinggi'],
        'no_akun_finger' => ['max' => 50, 'label' => 'No. Akun Finger'],
        'no_hp_utama' => ['max' => 30, 'label' => 'No. HP Utama'],
        'email_pribadi' => ['max' => 150, 'label' => 'Email Pribadi'],
        'no_ktp' => ['max' => 30, 'label' => 'No. KTP'],
        'no_kk' => ['max' => 30, 'label' => 'No. KK'],
        'alamat_jalan' => ['max' => 255, 'label' => 'Alamat Jalan'],
        'npwp' => ['max' => 30, 'label' => 'NPWP'],
        'no_bpjs' => ['max' => 30, 'label' => 'No. BPJS'],
        'no_rekening' => ['max' => 50, 'label' => 'No. Rekening'],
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
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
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

    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Format Isian');

        $allHeaders = array_values(array_merge(self::HEADERS, self::OPTIONAL_HEADERS));
        $lastCol = Coordinate::stringFromColumnIndex(count($allHeaders));

        $sheet->fromArray([$allHeaders], null, 'A1');
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastCol}1");
        $sheet->getStyle('A:C')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('S:Z')->getNumberFormat()->setFormatCode('@');

        foreach ($allHeaders as $index => $header) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $width = match ($header) {
                'Nama Pegawai', 'Unit Kerja', 'Jabatan Akademik', 'Jabatan Fungsional', 'Jabatan Struktural', 'Alamat Jalan' => 32,
                'Email Perguruan Tinggi', 'Email Pribadi', 'Tanggal Lahir (YYYY-MM-DD)', 'Hubungan Kerja' => 28,
                default => 22,
            };
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $referenceLists = [
            'Agama' => Agama::query()->orderBy('nama')->get(['nama', 'kode']),
            'Unit Kerja' => UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['nama', 'kode']),
            'Status Aktif' => StatusAktif::query()->orderBy('nama')->get(['nama', 'kode']),
            'Hubungan Kerja' => HubunganKerja::query()->orderBy('nama')->get(['nama', 'kode']),
            'Jabatan Akademik' => KlasifikasiSdm::query()->orderBy('nama')->get(['nama', 'kode']),
            'Status Pernikahan' => StatusPernikahan::query()->orderBy('nama')->get(['nama', 'kode']),
            'Jabatan Fungsional' => JabatanFungsional::query()->orderBy('nama')->get(['nama', 'kode']),
            'Jabatan Struktural' => JabatanStruktural::query()->where('is_active', true)->orderBy('nama')->get(['nama', 'kode']),
            'Bank' => Bank::query()->orderBy('nama')->get(['nama', 'kode']),
            'Suku' => Suku::query()->orderBy('nama')->get(['nama']),
            'Golongan Darah' => GolonganDarah::query()->orderBy('id')->get(['nama']),
        ];

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');

        $referenceHeaders = [];
        foreach ($referenceLists as $referenceName => $items) {
            $referenceHeaders[] = "{$referenceName} - Nama";
            if (! in_array($referenceName, ['Suku', 'Golongan Darah'], true)) {
                $referenceHeaders[] = "{$referenceName} - Kode";
            }
        }

        $lastRefCol = Coordinate::stringFromColumnIndex(count($referenceHeaders));
        $referenceSheet->fromArray([$referenceHeaders], null, 'A1');
        $referenceSheet->getStyle("A1:{$lastRefCol}1")->getFont()->setBold(true);
        $referenceSheet->freezePane('A2');
        $referenceSheet->setAutoFilter("A1:{$lastRefCol}1");

        $highestReferenceCount = max(
            1,
            ...array_values(array_map(static fn ($references): int => $references->count(), $referenceLists)),
        );

        for ($rowOffset = 0; $rowOffset < $highestReferenceCount; $rowOffset++) {
            $rowNumber = $rowOffset + 2;
            $referenceColumn = 1;

            foreach ($referenceLists as $referenceName => $references) {
                $hasCode = ! in_array($referenceName, ['Suku', 'Golongan Darah'], true);
                $reference = $references->get($rowOffset);

                if ($reference !== null) {
                    $referenceSheet->setCellValueExplicit(
                        Coordinate::stringFromColumnIndex($referenceColumn).$rowNumber,
                        (string) $reference->nama,
                        DataType::TYPE_STRING,
                    );

                    if ($hasCode) {
                        $referenceSheet->setCellValueExplicit(
                            Coordinate::stringFromColumnIndex($referenceColumn + 1).$rowNumber,
                            (string) $reference->kode,
                            DataType::TYPE_STRING,
                        );
                    }
                }

                $referenceColumn += $hasCode ? 2 : 1;
            }
        }

        for ($columnIndex = 1; $columnIndex <= count($referenceHeaders); $columnIndex++) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $headerText = $referenceHeaders[$columnIndex - 1];
            $referenceSheet->getColumnDimension($column)->setWidth(str_ends_with($headerText, '- Kode') ? 18 : 34);
        }

        return $spreadsheet;
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = $this->buildTemplateSpreadsheet();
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

        $mappedColumns = [];
        $missingHeaders = [];

        foreach (self::HEADER_ALIASES as $field => $aliases) {
            $foundIndex = null;

            foreach ($aliases as $alias) {
                $normalized = mb_strtolower($alias);
                if (isset($columns[$normalized])) {
                    $foundIndex = $columns[$normalized];
                    break;
                }
            }

            if ($foundIndex !== null) {
                $mappedColumns[$field] = $foundIndex;
            } elseif (in_array($field, self::REQUIRED_HEADER_FIELDS, true)) {
                $missingHeaders[] = self::HEADERS[$field] ?? $aliases[0];
            }
        }

        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak sesuai template. Kolom wajib yang belum ditemukan: '.implode(', ', $missingHeaders).'.',
            ]);
        }

        return $mappedColumns;
    }

    /**
     * @param  array<string, int>  $columns
     * @return array<string, mixed>|null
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

        $nip = $this->optionalIdentifier($values['nip'] ?? '', 30, 'NUP');
        $nama = $this->requiredText($values['nama'] ?? '', 150, 'Nama Pegawai');
        $rawGender = trim((string) ($values['jenis_kelamin'] ?? ''));
        $jenisKelamin = null;

        if ($rawGender !== '' && $rawGender !== '-') {
            $normalizedGender = mb_strtoupper($rawGender);
            $jenisKelamin = match ($normalizedGender) {
                'L', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA' => 'L',
                'P', 'PEREMPUAN', 'WANITA' => 'P',
                default => throw new InvalidArgumentException('Jenis Kelamin harus diisi L atau P.'),
            };
        }

        $row = [
            'row_number' => $rowNumber,
            'nip' => $nip,
            'nidn' => $this->optionalIdentifier($values['nidn'] ?? '', 30, 'NIDN'),
            'nuptk' => $this->optionalIdentifier($values['nuptk'] ?? '', 30, 'NUPTK'),
            'nama' => $nama,
            'jenis_kelamin' => $jenisKelamin,
            'tanggal_lahir' => $values['tanggal_lahir'] ?? null,
        ];

        foreach (self::REFERENCE_FIELDS as $field => $definition) {
            $raw = $values[$field] ?? '';
            $row[$field] = $definition['required']
                ? $this->requiredCode($raw, $definition['label'])
                : $this->optionalCode($raw, $definition['label']);
        }

        foreach (self::OPTIONAL_TEXT_FIELDS as $field => $meta) {
            $row[$field] = $this->optionalText($values[$field] ?? '', $meta['max'], $meta['label']);
        }

        return $row;
    }

    private function readBirthDate(Cell $cell): ?string
    {
        $rawValue = $cell->getValue();

        if ($rawValue === null || in_array(trim((string) $rawValue), ['', '-'], true)) {
            return null;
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

    private function optionalIdentifier(string $value, int $maximumLength, string $label): ?string
    {
        $trimmed = trim($value);

        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        return $this->optionalText($trimmed, $maximumLength, $label);
    }

    private function optionalText(string $value, int $maximumLength, string $label): ?string
    {
        if ($value === '' || $value === '-') {
            return null;
        }

        if (mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException("{$label} maksimal {$maximumLength} karakter.");
        }

        return $value;
    }

    private function requiredCode(string $value, string $label): string
    {
        return mb_strtoupper($this->requiredText($value, 150, $label));
    }

    private function optionalCode(string $value, string $label): ?string
    {
        $text = $this->optionalText($value, 150, $label);

        return $text !== null ? mb_strtoupper($text) : null;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function resolveReferenceCodes(array $rows): array
    {
        $referenceMaps = [];

        foreach (self::REFERENCE_FIELDS as $field => $definition) {
            $values = array_values(array_unique(array_filter(
                array_column($rows, $field),
                static fn ($value): bool => is_string($value) && $value !== '',
            )));

            $referenceMaps[$field] = $values !== []
                ? $this->idsByCodeOrName($definition['model'], $values, $definition['has_kode'])
                : [];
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
                $value = $row[$field];

                if ($value === null) {
                    $row[$definition['id_field']] = null;
                    continue;
                }

                $id = $referenceMaps[$field][mb_strtoupper($value)] ?? null;

                if ($id === null) {
                    $errors[] = "Baris {$row['row_number']}: {$definition['label']} {$value} tidak ditemukan atau namanya tidak unik; periksa sheet Referensi.";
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
    private function idsByCodeOrName(string $modelClass, array $values, bool $hasKode): array
    {
        $requestedValues = array_fill_keys(array_map(
            static fn (string $value): string => mb_strtoupper($value),
            $values,
        ), true);
        $idsByCode = [];
        $idsByName = [];
        $ambiguousNames = [];

        $selectColumns = $hasKode ? ['id', 'kode', 'nama'] : ['id', 'nama'];

        foreach ($modelClass::query()->get($selectColumns) as $reference) {
            $id = (int) $reference->id;
            $normalizedName = mb_strtoupper((string) $reference->nama);

            if ($hasKode) {
                $normalizedCode = mb_strtoupper((string) $reference->kode);
                if (isset($requestedValues[$normalizedCode])) {
                    $idsByCode[$normalizedCode] = $id;
                }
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
     * @param  list<array<string, mixed>>  $rows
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
            'gelar_depan' => $row['gelar_depan'],
            'gelar_belakang' => $row['gelar_belakang'],
            'jenis_kelamin' => $row['jenis_kelamin'],
            'agama_id' => $row['agama_id'],
            'tempat_lahir' => $row['tempat_lahir'],
            'tanggal_lahir' => $row['tanggal_lahir'],
            'status_pernikahan_id' => $row['status_pernikahan_id'],
            'unit_kerja_id' => $row['unit_kerja_id'],
            'status_aktif_id' => $row['status_aktif_id'],
            'hubungan_kerja_id' => $row['hubungan_kerja_id'],
            'klasifikasi_sdm_id' => $row['klasifikasi_sdm_id'],
            'jabatan_fungsional_id' => $row['jabatan_fungsional_id'],
            'jabatan_struktural_id' => $row['jabatan_struktural_id'],
            'email_perguruan_tinggi' => $row['email_perguruan_tinggi'],
            'no_akun_finger' => $row['no_akun_finger'],
            'no_hp_utama' => $row['no_hp_utama'],
            'email_pribadi' => $row['email_pribadi'],
            'no_ktp' => $row['no_ktp'],
            'no_kk' => $row['no_kk'],
            'alamat_jalan' => $row['alamat_jalan'],
            'npwp' => $row['npwp'],
            'no_bpjs' => $row['no_bpjs'],
            'bank_id' => $row['bank_id'],
            'no_rekening' => $row['no_rekening'],
            'suku_id' => $row['suku_id'],
            'golongan_darah_id' => $row['golongan_darah_id'],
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
