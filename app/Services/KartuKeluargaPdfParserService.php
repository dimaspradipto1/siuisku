<?php

namespace App\Services;

use App\Http\Controllers\PortalPegawaiController;
use App\Models\KeluargaPegawai;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class KartuKeluargaPdfParserService
{
    /**
     * Ekstrak teks dari file PDF Kartu Keluarga dan sinkronkan otomatis ke tabel keluarga_pegawais.
     *
     * @return array{is_kk: bool, has_text: bool, no_kk: ?string, imported_count: int, by_hubungan: array{pasangan: int, anak: int, orang_tua: int}}
     */
    public function syncFromPdf(
        Pegawai $pegawai,
        string $absolutePath,
        string $namaDokumen = '',
        string $fileName = '',
        ?string $userName = null,
    ): array {
        $emptyResult = [
            'is_kk' => false,
            'has_text' => false,
            'no_kk' => null,
            'imported_count' => 0,
            'by_hubungan' => ['pasangan' => 0, 'anak' => 0, 'orang_tua' => 0],
        ];

        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return $emptyResult;
        }

        $isKkByName = $this->looksLikeKkName($namaDokumen) || $this->looksLikeKkName($fileName);
        $text = $this->extractTextFromPdf($absolutePath);
        $hasText = mb_strlen(trim($text)) >= 30;
        $isKkByContent = $hasText && (bool) preg_match('/KARTU\s+KELUARGA/i', $text);

        if (! $isKkByName && ! $isKkByContent) {
            return $emptyResult;
        }

        $result = $emptyResult;
        $result['is_kk'] = true;
        $result['has_text'] = $hasText;

        if (! $hasText) {
            return $result;
        }

        $parsed = $this->parseText($text);
        $result['no_kk'] = $parsed['no_kk'];

        if (filled($parsed['no_kk']) && blank($pegawai->no_kk)) {
            $pegawai->update(['no_kk' => $parsed['no_kk']]);
        }

        if ($parsed['members'] === [] || ! Schema::hasTable('keluarga_pegawais')) {
            return $result;
        }

        // Identifikasi baris milik pegawai sendiri
        $selfIndex = $this->findSelfMemberIndex($parsed['members'], $pegawai, $userName);
        $selfRole = $selfIndex !== null
            ? strtoupper((string) ($parsed['members'][$selfIndex]['status_hubungan_kk'] ?? ''))
            : '';

        $recordsToSync = [];

        foreach ($parsed['members'] as $idx => $member) {
            if ($idx === $selfIndex) {
                continue;
            }

            $kkRole = strtoupper((string) ($member['status_hubungan_kk'] ?? ''));
            $mapped = $this->mapMemberToHubungan($kkRole, $selfRole, $member['jenis_kelamin'] ?? null);
            if ($mapped === null) {
                continue;
            }

            $recordsToSync[] = [
                'hubungan' => $mapped['hubungan'],
                'status_hubungan' => $mapped['status_hubungan'],
                'nama' => $this->formatPersonName($member['nama']),
                'jenis_kelamin' => $member['jenis_kelamin'],
                'tempat_lahir' => $member['tempat_lahir'] ? $this->formatTitle($member['tempat_lahir']) : null,
                'tanggal_lahir' => $member['tanggal_lahir'],
                'pekerjaan' => $member['pekerjaan'] ? $this->formatTitle($member['pekerjaan']) : null,
            ];
        }

        // Tambahkan nama Ayah & Ibu dari baris milik pegawai sendiri pada Tabel 2 KK
        if ($selfIndex !== null) {
            $selfMember = $parsed['members'][$selfIndex];
            if (filled($selfMember['nama_ayah'] ?? null)) {
                $recordsToSync[] = [
                    'hubungan' => KeluargaPegawai::HUBUNGAN_ORANG_TUA,
                    'status_hubungan' => 'Ayah Kandung',
                    'nama' => $this->formatPersonName((string) $selfMember['nama_ayah']),
                    'jenis_kelamin' => 'L',
                    'tempat_lahir' => null,
                    'tanggal_lahir' => null,
                    'pekerjaan' => null,
                ];
            }
            if (filled($selfMember['nama_ibu'] ?? null)) {
                $recordsToSync[] = [
                    'hubungan' => KeluargaPegawai::HUBUNGAN_ORANG_TUA,
                    'status_hubungan' => 'Ibu Kandung',
                    'nama' => $this->formatPersonName((string) $selfMember['nama_ibu']),
                    'jenis_kelamin' => 'P',
                    'tempat_lahir' => null,
                    'tanggal_lahir' => null,
                    'pekerjaan' => null,
                ];
            }
        }

        $existing = KeluargaPegawai::query()
            ->where('pegawai_id', $pegawai->id)
            ->get();

        $seenKeys = [];
        foreach ($recordsToSync as $item) {
            $cleanName = PortalPegawaiController::cleanPersonName($item['nama']);
            if (mb_strlen($cleanName) < 2) {
                continue;
            }

            $dedupKey = $item['hubungan'].'|'.$cleanName;
            if (isset($seenKeys[$dedupKey])) {
                continue;
            }
            $seenKeys[$dedupKey] = true;

            $match = $existing->first(fn (KeluargaPegawai $k): bool => $k->hubungan === $item['hubungan']
                && PortalPegawaiController::cleanPersonName((string) $k->nama) === $cleanName);

            if ($match) {
                $match->update([
                    'jenis_kelamin' => $match->jenis_kelamin ?: $item['jenis_kelamin'],
                    'tempat_lahir' => $match->tempat_lahir ?: $item['tempat_lahir'],
                    'tanggal_lahir' => $match->tanggal_lahir ?: $item['tanggal_lahir'],
                    'status_hubungan' => $match->status_hubungan ?: $item['status_hubungan'],
                    'pekerjaan' => $match->pekerjaan ?: $item['pekerjaan'],
                    'status' => KeluargaPegawai::STATUS_DISETUJUI,
                ]);
            } else {
                $created = KeluargaPegawai::create([
                    'pegawai_id' => $pegawai->id,
                    'hubungan' => $item['hubungan'],
                    'nama' => $item['nama'],
                    'jenis_kelamin' => $item['jenis_kelamin'],
                    'tempat_lahir' => $item['tempat_lahir'],
                    'tanggal_lahir' => $item['tanggal_lahir'],
                    'status_hubungan' => $item['status_hubungan'],
                    'pekerjaan' => $item['pekerjaan'],
                    'tanggal_diajukan' => now('Asia/Jakarta')->toDateString(),
                    'status' => KeluargaPegawai::STATUS_DISETUJUI,
                ]);
                $existing->push($created);
            }

            $result['imported_count']++;
            $result['by_hubungan'][$item['hubungan']]++;
        }

        return $result;
    }

    public function extractTextFromPdf(string $absolutePath): string
    {
        // 1. Utama: Smalot PdfParser (mendukung compressed streams, CMap, CID fonts e-KK Dukcapil)
        if (class_exists(\Smalot\PdfParser\Parser::class)) {
            try {
                $parser = new \Smalot\PdfParser\Parser;
                $pdf = $parser->parseFile($absolutePath);
                $text = trim((string) $pdf->getText());
                if ($text !== '') {
                    return $text;
                }
            } catch (Throwable $e) {
                Log::warning('KartuKeluargaPdfParserService smalot fallback: '.$e->getMessage());
            }
        }

        // 2. Fallback pure-PHP (cPanel-safe jika vendor smalot belum ter-install)
        return $this->extractTextPurePhp($absolutePath);
    }

    /**
     * Parse teks Kartu Keluarga Indonesia (Tabel 1 Identitas + Tabel 2 Status & Orang Tua).
     *
     * @return array{no_kk: ?string, members: array<int, array<string, mixed>>}
     */
    public function parseText(string $text): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);

        // Ekstrak Nomor KK (16 digit setelah No. / KARTU KELUARGA)
        $noKk = null;
        if (preg_match('/(?:KARTU\s+KELUARGA[\s\S]{0,80}?No\.?\s*[:\s]*|No\.?\s*KK\s*[:\s]*)(\d{16})/i', $normalized, $m)) {
            $noKk = $m[1];
        } elseif (preg_match('/No\.?\s*[:\s]*(\d{16})/i', $normalized, $m)) {
            $noKk = $m[1];
        }

        $lines = array_values(array_filter(
            array_map(fn (string $l): string => trim(preg_replace('/\s+/', ' ', $l) ?? ''), explode("\n", $normalized)),
            fn (string $l): bool => $l !== ''
        ));

        $table1 = [];
        $table2 = [];

        $agamaPattern = '(?:ISLAM|KRISTEN|KATOLIK|KATHOLIK|HINDU|BUDDHA|BUDHA|KHONGHUCU|KONGHUCU|KEPERCAYAAN)';
        $hubunganPattern = '(KEPALA\s+KELUARGA|SUAMI|ISTRI|ANAK|MENANTU|CUCU|ORANG\s+TUA|MERTUA|FAMILI\s+LAIN|PEMBANTU|LAINNYA)';

        foreach ($lines as $line) {
            // Tabel 1: [No] Nama Lengkap | 16-digit NIK | LAKI-LAKI/PEREMPUAN | Tempat Lahir | DD-MM-YYYY | [Agama ...]
            if (preg_match('/^(?:(\d{1,2})\s+)?([A-Z][A-Z0-9\s\.\'\-,]{2,80}?)\s+(\d{16})\s+(LAKI[\-\s]?LAKI|PEREMPUAN)\s+([A-Z\s\.\-\/]{2,45}?)\s+(\d{2}[\-\/]\d{2}[\-\/]\d{4})(?:\s+(.*))?$/i', $line, $m)) {
                $rowNo = $m[1] !== '' ? (int) $m[1] : (count($table1) + 1);
                $nama = trim($m[2]);
                $nik = $m[3];
                $jk = stripos($m[4], 'LAKI') !== false ? 'L' : 'P';
                $tempatLahir = trim($m[5]);
                $tanggalLahir = $this->parseDateDmy($m[6]);
                $rest = trim((string) ($m[7] ?? ''));

                // Ekstrak pekerjaan dari sisa kolom (Agama | Pendidikan | Jenis Pekerjaan | Gol Darah)
                $pekerjaan = $this->extractPekerjaanFromRest($rest, $agamaPattern);

                $table1[$rowNo] = [
                    'row_no' => $rowNo,
                    'nama' => $nama,
                    'nik' => $nik,
                    'jenis_kelamin' => $jk,
                    'tempat_lahir' => $tempatLahir,
                    'tanggal_lahir' => $tanggalLahir,
                    'pekerjaan' => $pekerjaan,
                    'status_hubungan_kk' => null,
                    'nama_ayah' => null,
                    'nama_ibu' => null,
                ];

                continue;
            }

            // Tabel 2: [No] Status Perkawinan | [Tgl Kawin] | Status Hubungan | WNI/WNA | [Paspor] | [KITAP] | Nama Ayah | Nama Ibu
            if (preg_match('/^(?:(\d{1,2})\s+)?.*?\b'.$hubunganPattern.'\b\s+(WNI|WNA)(?:\s+(.*))?$/i', $line, $m)) {
                $rowNo = $m[1] !== '' ? (int) $m[1] : (count($table2) + 1);
                $statusHub = strtoupper(preg_replace('/\s+/', ' ', trim($m[2])) ?? '');
                $tail = trim((string) ($m[4] ?? ''));
                [$ayah, $ibu] = $this->extractParentsFromTail($tail);

                $table2[$rowNo] = [
                    'status_hubungan_kk' => $statusHub,
                    'nama_ayah' => $ayah,
                    'nama_ibu' => $ibu,
                ];
            }
        }

        // Gabungkan Tabel 1 & Tabel 2 berdasarkan nomor baris (atau urutan sekuensial)
        $members = [];
        $table2Seq = array_values($table2);
        $seqIdx = 0;

        foreach ($table1 as $rowNo => $m1) {
            $m2 = $table2[$rowNo] ?? ($table2Seq[$seqIdx] ?? null);
            if ($m2 !== null) {
                $m1['status_hubungan_kk'] = $m2['status_hubungan_kk'];
                $m1['nama_ayah'] = $m2['nama_ayah'];
                $m1['nama_ibu'] = $m2['nama_ibu'];
            }
            $members[] = $m1;
            $seqIdx++;
        }

        return [
            'no_kk' => $noKk,
            'members' => $members,
        ];
    }

    private function looksLikeKkName(string $name): bool
    {
        $lower = mb_strtolower(trim($name));
        if ($lower === '') {
            return false;
        }

        return str_contains($lower, 'kartu keluarga')
            || (bool) preg_match('/(?:^|[\s_\-\(\[])kk(?:$|[\s_\-\)\]\.])/i', $lower);
    }

    private function parseDateDmy(string $raw): ?string
    {
        $clean = str_replace('/', '-', trim($raw));
        try {
            return Carbon::createFromFormat('d-m-Y', $clean)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function extractPekerjaanFromRest(string $rest, string $agamaPattern): ?string
    {
        if ($rest === '') {
            return null;
        }

        // Hapus golongan darah di ujung baris (A, B, AB, O, TIDAK TAHU, -)
        $clean = preg_replace('/\s+(?:TIDAK\s+TAHU|AB|A|B|O|\-)\s*$/i', '', $rest) ?? $rest;

        // Coba cocokkan pekerjaan umum di KK Dukcapil
        $knownJobs = [
            'BELUM/TIDAK BEKERJA', 'BELUM / TIDAK BEKERJA', 'MENGURUS RUMAH TANGGA',
            'PELAJAR/MAHASISWA', 'PELAJAR / MAHASISWA', 'PENSIUNAN', 'PEGAWAI NEGERI SIPIL', 'PNS',
            'TNI', 'POLRI', 'KARYAWAN SWASTA', 'KARYAWAN BUMN', 'KARYAWAN BUMD', 'KARYAWAN HONORER',
            'WIRASWASTA', 'DOSEN', 'GURU', 'DOKTER', 'BIDAN', 'PERAWAT', 'PETANI/PEKEBUN',
            'NELAYAN/PERIKANAN', 'PEDAGANG', 'BURUH HARIAN LEPAS', 'USTADZ/MUBALIGH',
            'PENGACARA', 'NOTARIS', 'ARSITEK', 'AKUNTAN', 'KONSULTAN', 'SOPIR', 'MEKANIK',
        ];
        foreach ($knownJobs as $job) {
            if (stripos($clean, $job) !== false) {
                return $job;
            }
        }

        // Fallback: hapus agama & pendidikan umum di awal
        $afterAgama = preg_replace('/^'.$agamaPattern.'\s+/i', '', $clean) ?? $clean;
        $afterEdu = preg_replace('/^(?:TIDAK\/BELUM\s+SEKOLAH|BELUM\s+TAMAT\s+SD\/SEDERAJAT|TAMAT\s+SD\/SEDERAJAT|SLTP\/SEDERAJAT|SLTA\/SEDERAJAT|DIPLOMA\s+I\/II|AKADEMI\/DIPLOMA\s+III\/S\.?\s*MUDA|DIPLOMA\s+IV\/STRATA\s+I|STRATA\s+I+|STRATA\s+II|STRATA\s+III|S1|S2|S3)\s+/i', '', $afterAgama) ?? $afterAgama;
        $candidate = trim($afterEdu);

        return ($candidate !== '' && $candidate !== '-' && mb_strlen($candidate) <= 80) ? $candidate : null;
    }

    /**
     * Ekstrak Nama Ayah & Nama Ibu dari sisa kolom Tabel 2 setelah WNI/WNA.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function extractParentsFromTail(string $tail): array
    {
        if ($tail === '') {
            return [null, null];
        }

        // Buang token No. Paspor & No. KITAP (biasanya "-" atau kode alfanumerik dengan angka)
        $clean = preg_replace('/^(?:(?:\-|[A-Z0-9]*\d[A-Z0-9\-]*)\s+){1,2}/i', '', $tail) ?? $tail;
        $clean = trim($clean, " \t\n\r\0\x0B-|");
        if ($clean === '') {
            return [null, null];
        }

        // Jika dipisah delimiter "|" atau tab/multi-spasi asli
        if (str_contains($clean, '|')) {
            $parts = array_values(array_filter(array_map('trim', explode('|', $clean)), fn (string $p) => $p !== '' && $p !== '-'));

            return [$parts[0] ?? null, $parts[1] ?? null];
        }

        // Jika dua nama (minimal 2 kata total), bagi secara seimbang hanya jika formatnya jelas
        $words = preg_split('/\s+/', $clean) ?: [];
        if (count($words) === 2) {
            return [$words[0], $words[1]];
        }
        if (count($words) === 4) {
            return [$words[0].' '.$words[1], $words[2].' '.$words[3]];
        }

        return [null, null];
    }

    /**
     * @param  array<int, array<string, mixed>>  $members
     */
    private function findSelfMemberIndex(array $members, Pegawai $pegawai, ?string $userName): ?int
    {
        $pegawaiNik = preg_replace('/\D+/', '', (string) ($pegawai->no_ktp ?? '')) ?? '';
        $candidates = array_values(array_unique(array_filter([
            PortalPegawaiController::cleanPersonName((string) $pegawai->nama),
            filled($userName) ? PortalPegawaiController::cleanPersonName((string) $userName) : '',
        ], fn (string $n) => mb_strlen($n) >= 3)));

        foreach ($members as $idx => $member) {
            if ($pegawaiNik !== '' && ($member['nik'] ?? '') === $pegawaiNik) {
                return $idx;
            }
        }

        foreach ($members as $idx => $member) {
            $mClean = PortalPegawaiController::cleanPersonName((string) ($member['nama'] ?? ''));
            if ($mClean === '') {
                continue;
            }
            $mPhonetic = PresensiMesinImportService::phoneticName($mClean);
            foreach ($candidates as $cand) {
                $candPhonetic = PresensiMesinImportService::phoneticName($cand);
                if (
                    $mClean === $cand
                    || ($mPhonetic !== '' && $mPhonetic === $candPhonetic)
                    || (mb_strlen($mClean) >= 5 && str_contains($cand, $mClean))
                    || (mb_strlen($cand) >= 5 && str_contains($mClean, $cand))
                ) {
                    return $idx;
                }
            }
        }

        return null;
    }

    /**
     * @return array{hubungan: string, status_hubungan: string}|null
     */
    private function mapMemberToHubungan(string $kkRole, string $selfRole, ?string $jk): ?array
    {
        if ($selfRole === 'ANAK') {
            if (in_array($kkRole, ['KEPALA KELUARGA', 'SUAMI', 'ISTRI'], true)) {
                return [
                    'hubungan' => KeluargaPegawai::HUBUNGAN_ORANG_TUA,
                    'status_hubungan' => $jk === 'P' ? 'Ibu Kandung' : 'Ayah Kandung',
                ];
            }

            return null;
        }

        if ($kkRole === 'ISTRI') {
            return ['hubungan' => KeluargaPegawai::HUBUNGAN_PASANGAN, 'status_hubungan' => 'Istri'];
        }
        if ($kkRole === 'SUAMI') {
            return ['hubungan' => KeluargaPegawai::HUBUNGAN_PASANGAN, 'status_hubungan' => 'Suami'];
        }
        if ($kkRole === 'KEPALA KELUARGA' && in_array($selfRole, ['ISTRI', 'SUAMI'], true)) {
            return [
                'hubungan' => KeluargaPegawai::HUBUNGAN_PASANGAN,
                'status_hubungan' => $jk === 'P' ? 'Istri' : 'Suami',
            ];
        }
        if ($kkRole === 'ANAK') {
            return ['hubungan' => KeluargaPegawai::HUBUNGAN_ANAK, 'status_hubungan' => 'Anak Kandung'];
        }
        if (in_array($kkRole, ['ORANG TUA', 'MERTUA'], true)) {
            $statusLabel = $kkRole === 'MERTUA'
                ? ($jk === 'P' ? 'Ibu Mertua' : 'Ayah Mertua')
                : ($jk === 'P' ? 'Ibu Kandung' : 'Ayah Kandung');

            return ['hubungan' => KeluargaPegawai::HUBUNGAN_ORANG_TUA, 'status_hubungan' => $statusLabel];
        }

        return null;
    }

    private function formatPersonName(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');

        return mb_convert_case(mb_strtolower($clean), MB_CASE_TITLE, 'UTF-8');
    }

    private function formatTitle(string $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');

        return mb_convert_case(mb_strtolower($clean), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Pure-PHP PDF text extractor fallback untuk stream plain & FlateDecode.
     */
    private function extractTextPurePhp(string $absolutePath): string
    {
        $content = @file_get_contents($absolutePath);
        if (! is_string($content) || $content === '') {
            return '';
        }

        $chunks = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $content, $streams)) {
            foreach ($streams[1] as $rawStream) {
                $decoded = @gzuncompress($rawStream);
                if ($decoded === false) {
                    $decoded = @gzinflate($rawStream);
                }
                $streamData = is_string($decoded) ? $decoded : $rawStream;
                $extracted = $this->extractPdfStrings($streamData);
                if ($extracted !== '') {
                    $chunks[] = $extracted;
                }
            }
        }

        if ($chunks === []) {
            $extracted = $this->extractPdfStrings($content);
            if ($extracted !== '') {
                $chunks[] = $extracted;
            }
        }

        return trim(implode("\n", $chunks));
    }

    private function extractPdfStrings(string $stream): string
    {
        $lines = [];
        if (preg_match_all('/BT(.*?)ET/s', $stream, $blocks)) {
            foreach ($blocks[1] as $block) {
                $parts = [];
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(.*?)\]\s*TJ/s', $block, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        if (isset($m[1]) && $m[1] !== '') {
                            if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $m[1], $arrParts)) {
                                foreach ($arrParts[0] as $p) {
                                    $parts[] = $this->unescapePdfString(substr($p, 1, -1));
                                }
                            }
                        } else {
                            $inner = preg_replace('/\s*Tj$/', '', $m[0]) ?? '';
                            $parts[] = $this->unescapePdfString(substr($inner, 1, -1));
                        }
                    }
                }
                $line = trim(implode(' ', $parts));
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        }

        return implode("\n", $lines);
    }

    private function unescapePdfString(string $s): string
    {
        return str_replace(
            ['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'],
            ['(', ')', '\\', "\n", "\r", ' '],
            $s
        );
    }
}
