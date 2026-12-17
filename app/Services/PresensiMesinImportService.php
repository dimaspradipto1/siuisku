<?php

namespace App\Services;

use App\Http\Controllers\PortalPegawaiController;
use App\Models\Pegawai;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        $matcher = self::buildPegawaiMatcher();
        $matched = 0;
        $latestDate = null;

        foreach ($records as &$record) {
            $record['pegawai_id'] = self::matchPegawaiId(
                (string) $record['finger_id'],
                (string) $record['nama_pegawai'],
                $matcher,
            );
            if ($record['pegawai_id'] !== null) {
                $matched++;
            }
            if ($latestDate === null || $record['tanggal_absensi'] > $latestDate) {
                $latestDate = $record['tanggal_absensi'];
            }
        }
        unset($record);

        $imported = 0;
        DB::transaction(function () use ($records, &$imported): void {
            foreach (array_chunk($records, 500) as $batch) {
                $imported += DB::table('presensi_mesins')->insertOrIgnore($batch);
            }

            // Jika ada log duplikat lama yang sebelumnya pegawai_id-nya NULL / salah, perbarui relasinya
            foreach (array_chunk($records, 500) as $batch) {
                foreach ($batch as $row) {
                    if ($row['pegawai_id'] !== null) {
                        DB::table('presensi_mesins')
                            ->where('source_hash', $row['source_hash'])
                            ->where(function ($q) use ($row): void {
                                $q->whereNull('pegawai_id')->orWhere('pegawai_id', '!=', $row['pegawai_id']);
                            })
                            ->update(['pegawai_id' => $row['pegawai_id']]);
                    }
                }
            }
        });

        return [
            'total' => \count($records),
            'imported' => $imported,
            'duplicates' => \count($records) - $imported,
            'matched' => $matched,
            'latest_date' => $latestDate,
        ];
    }

    /**
     * Tentukan tanggal default tampilan Kehadiran: jika tanggal tidak diminta dan
     * hari ini belum memiliki data, otomatis arahkan ke tanggal data terbaru.
     */
    public static function resolveDefaultTanggal(?string $requestedTanggal): string
    {
        if (filled($requestedTanggal)) {
            return (string) $requestedTanggal;
        }

        $today = now('Asia/Jakarta')->toDateString();

        $hasToday = (Schema::hasTable('presensi_mesins') && DB::table('presensi_mesins')->whereDate('tanggal_absensi', $today)->exists())
            || (Schema::hasTable('presensi_harians') && DB::table('presensi_harians')->whereDate('tanggal', $today)->exists());

        if ($hasToday) {
            return $today;
        }

        $maxMesin = Schema::hasTable('presensi_mesins') ? DB::table('presensi_mesins')->max('tanggal_absensi') : null;
        $maxHarian = Schema::hasTable('presensi_harians') ? DB::table('presensi_harians')->max('tanggal') : null;

        $candidates = array_values(array_filter([
            $maxMesin ? substr((string) $maxMesin, 0, 10) : null,
            $maxHarian ? substr((string) $maxHarian, 0, 10) : null,
        ]));

        if ($candidates === []) {
            return $today;
        }

        rsort($candidates);

        return $candidates[0];
    }

    /**
     * Tautkan ulang seluruh log presensi_mesins yang sudah tersimpan ke pegawai_id yang tepat
     * berdasarkan NUP atau Nama Pegawai (bukan angka slot finger_id mentah).
     */
    public static function relinkAllExistingLogs(): int
    {
        if (! Schema::hasTable('presensi_mesins') || ! Schema::hasTable('pegawais')) {
            return 0;
        }

        $matcher = self::buildPegawaiMatcher();
        $updated = 0;

        DB::table('presensi_mesins')
            ->select(['id', 'finger_id', 'nama_pegawai', 'pegawai_id'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($matcher, &$updated): void {
                foreach ($rows as $row) {
                    $resolved = self::matchPegawaiId(
                        (string) ($row->finger_id ?? ''),
                        (string) ($row->nama_pegawai ?? ''),
                        $matcher,
                    );
                    if ($resolved !== null && (int) $row->pegawai_id !== $resolved) {
                        DB::table('presensi_mesins')
                            ->where('id', $row->id)
                            ->update(['pegawai_id' => $resolved]);
                        $updated++;
                    }
                }
            });

        return $updated;
    }

    /**
     * @return array{byNip: array<string, int>, byCleanName: array<string, int>, byId: array<int, int>, pegawais: Collection}
     */
    private static function buildPegawaiMatcher(): array
    {
        // Prioritaskan baris pegawai yang sudah memiliki NUP & tertaut user_id
        $pegawais = Pegawai::query()
            ->select(['id', 'user_id', 'nip', 'nama'])
            ->orderByRaw("CASE WHEN user_id IS NOT NULL AND nip IS NOT NULL AND nip != '' THEN 0 WHEN nip IS NOT NULL AND nip != '' THEN 1 WHEN user_id IS NOT NULL THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        $byNip = [];
        $byCleanName = [];
        $byId = [];

        foreach ($pegawais as $p) {
            $id = (int) $p->id;
            $byId[$id] = $id;
            if (filled($p->nip)) {
                $nipKey = mb_strtolower(trim((string) $p->nip));
                $byNip[$nipKey] ??= $id;
            }
            $clean = PortalPegawaiController::cleanPersonName((string) $p->nama);
            if ($clean !== '') {
                $byCleanName[$clean] ??= $id;
            }
        }

        return [
            'byNip' => $byNip,
            'byCleanName' => $byCleanName,
            'byId' => $byId,
            'pegawais' => $pegawais,
        ];
    }

    /**
     * @param  array{byNip: array<string, int>, byCleanName: array<string, int>, byId: array<int, int>, pegawais: Collection}  $matcher
     */
    private static function matchPegawaiId(string $fingerId, string $namaPegawai, array $matcher): ?int
    {
        $fingerTrim = trim($fingerId);
        if ($fingerTrim !== '' && strlen($fingerTrim) >= 5) {
            $nipKey = mb_strtolower($fingerTrim);
            if (isset($matcher['byNip'][$nipKey])) {
                return $matcher['byNip'][$nipKey];
            }
        }

        $cleanName = PortalPegawaiController::cleanPersonName($namaPegawai);
        if ($cleanName !== '' && isset($matcher['byCleanName'][$cleanName])) {
            return $matcher['byCleanName'][$cleanName];
        }

        if (mb_strlen($cleanName) >= 4) {
            foreach ($matcher['pegawais'] as $p) {
                $pClean = PortalPegawaiController::cleanPersonName((string) $p->nama);
                if ($pClean !== '' && (str_contains($pClean, $cleanName) || str_contains($cleanName, $pClean))) {
                    return (int) $p->id;
                }
            }

            // Fallback fonetik & toleransi ejaan 1–2 huruf (mis. "RUSDIANTO" <-> "Rusdiyanto")
            $phoneticTarget = self::phoneticName($cleanName);
            $bestId = null;
            $bestDist = 3;
            foreach ($matcher['pegawais'] as $p) {
                $pClean = PortalPegawaiController::cleanPersonName((string) $p->nama);
                if ($pClean === '') {
                    continue;
                }
                if ($phoneticTarget !== '' && self::phoneticName($pClean) === $phoneticTarget) {
                    return (int) $p->id;
                }
                if (mb_strlen($cleanName) >= 6 && mb_strlen($pClean) >= 6) {
                    $dist = levenshtein($cleanName, $pClean);
                    if ($dist < $bestDist) {
                        $bestDist = $dist;
                        $bestId = (int) $p->id;
                    }
                }
            }
            if ($bestId !== null) {
                return $bestId;
            }
        }

        // Fallback terakhir: hanya jika finger_id numerik cocok persis dengan pegawais.id dan nama tidak bentrok
        if ($cleanName === '' && filter_var($fingerTrim, FILTER_VALIDATE_INT) !== false) {
            return $matcher['byId'][(int) $fingerTrim] ?? null;
        }

        return null;
    }

    private static function phoneticName(string $cleanName): string
    {
        $s = str_replace(['iy', 'yi', 'oe', 'dj', 'tj', 'ph'], ['i', 'i', 'u', 'j', 'c', 'f'], $cleanName);
        $s = preg_replace('/(.)\1+/', '$1', $s) ?? $s;

        return trim($s);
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
