<?php

namespace App\Services;

class AcademicTitleFormatterService
{
    /**
     * Kamus gelar belakang sesuai kaidah EYD V / Kemendikbudristek.
     * Key = huruf & angka tanpa spasi/titik (lowercase).
     *
     * @var array<string, string>
     */
    private const SUFFIX_MAP = [
        // Diploma
        'amd' => 'A.Md.',
        'amdkom' => 'A.Md.Kom.',
        'amdkeb' => 'A.Md.Keb.',
        'amdkep' => 'A.Md.Kep.',
        'amdkes' => 'A.Md.Kes.',
        'amdak' => 'A.Md.Ak.',
        'amdt' => 'A.Md.T.',
        'amdm' => 'A.Md.M.',
        'amdkl' => 'A.Md.K.L.',
        'amdpar' => 'A.Md.Par.',
        'amdfarm' => 'A.Md.Farm.',
        'amdgizi' => 'A.Md.Gz.',

        // Sarjana (S1 / D4)
        'skom' => 'S.Kom.',
        'st' => 'S.T.',
        'se' => 'S.E.',
        'sh' => 'S.H.',
        'spd' => 'S.Pd.',
        'spdi' => 'S.Pd.I.',
        'ssi' => 'S.Si.',
        'ssos' => 'S.Sos.',
        'sag' => 'S.Ag.',
        'skm' => 'S.K.M.',
        'skep' => 'S.Kep.',
        'skes' => 'S.Kes.',
        'skl' => 'S.K.L.',
        'sak' => 'S.Ak.',
        'sm' => 'S.M.',
        'smn' => 'S.Mn.',
        'spsi' => 'S.Psi.',
        'sikom' => 'S.I.Kom.',
        'sip' => 'S.I.P.',
        'sp' => 'S.P.',
        'spt' => 'S.Pt.',
        'spi' => 'S.Pi.',
        'sgz' => 'S.Gz.',
        'sfarm' => 'S.Farm.',
        'sked' => 'S.Ked.',
        'ss' => 'S.S.',
        'shum' => 'S.Hum.',
        'sst' => 'S.S.T.',
        'sab' => 'S.A.B.',
        'sap' => 'S.A.P.',
        'shi' => 'S.H.I.',
        'sei' => 'S.E.I.',
        'strkom' => 'S.Tr.Kom.',
        'strkeb' => 'S.Tr.Keb.',
        'strkep' => 'S.Tr.Kep.',
        'strkes' => 'S.Tr.Kes.',
        'strt' => 'S.Tr.T.',
        'strak' => 'S.Tr.Ak.',
        'strkl' => 'S.Tr.K.L.',

        // Magister (S2)
        'mkom' => 'M.Kom.',
        'mt' => 'M.T.',
        'mm' => 'M.M.',
        'msi' => 'M.Si.',
        'mpd' => 'M.Pd.',
        'mpdi' => 'M.Pd.I.',
        'mpdt' => 'M.Pd.T.',
        'mak' => 'M.Ak.',
        'mh' => 'M.H.',
        'mkm' => 'M.K.M.',
        'mkkk' => 'M.K.K.K.',
        'mkl' => 'M.K.L.',
        'mkes' => 'M.Kes.',
        'mkep' => 'M.Kep.',
        'msc' => 'M.Sc.',
        'meng' => 'M.Eng.',
        'mba' => 'M.B.A.',
        'ma' => 'M.A.',
        'mag' => 'M.Ag.',
        'msos' => 'M.Sos.',
        'mpsi' => 'M.Psi.',
        'mfarm' => 'M.Farm.',
        'mstat' => 'M.Stat.',
        'mmt' => 'M.M.T.',
        'mcs' => 'M.C.S.',
        'mpp' => 'M.P.P.',
        'mbm' => 'M.B.M.',
        'mhum' => 'M.Hum.',
        'mtrkom' => 'M.Tr.Kom.',
        'mmrs' => 'M.M.R.S.',
        'mars' => 'M.A.R.S.',
        'mkn' => 'M.Kn.',
        'mhi' => 'M.H.I.',
        'mei' => 'M.E.I.',
        'me' => 'M.E.',

        // Doktor & Profesi / Sertifikasi
        'phd' => 'Ph.D.',
        'ns' => 'Ns.',
        'apt' => 'Apt.',
        'bdn' => 'Bdn.',
        'ak' => 'Ak.',
        'ca' => 'C.A.',
        'cpa' => 'CPA.',
        'bkp' => 'BKP.',
        'ipu' => 'IPU.',
        'ipm' => 'IPM.',
        'ipp' => 'IPP.',
        'aseaneng' => 'ASEAN Eng.',
        'acpe' => 'ACPE.',
        'spa' => 'Sp.A.',
        'spog' => 'Sp.OG.',
        'sppd' => 'Sp.PD.',
    ];

    /**
     * Kamus gelar depan sesuai kaidah EYD V / Kemendikbudristek.
     *
     * @var array<string, string>
     */
    private const PREFIX_MAP = [
        'assocprof' => 'Assoc. Prof.',
        'prof' => 'Prof.',
        'dr' => 'Dr.',
        'drg' => 'drg.',
        'ir' => 'Ir.',
        'drs' => 'Drs.',
        'dra' => 'Dra.',
        'h' => 'H.',
        'hj' => 'Hj.',
    ];

    public function formatGelarDepan(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw === '-') {
            return null;
        }

        // Tangani "Assoc. Prof." sebagai satu kesatuan
        $normalized = preg_replace('/assoc\.?\s*prof\.?/i', 'ASSOCPROF', $raw) ?? $raw;
        $normalized = str_replace(',', ' ', $normalized);
        $tokens = preg_split('/\s+/', trim($normalized)) ?: [];

        $out = [];
        foreach ($tokens as $token) {
            $trimmed = trim($token, " .,");
            if ($trimmed === '') {
                continue;
            }

            $key = strtolower(preg_replace('/[^a-zA-Z]/', '', $trimmed) ?? '');
            if ($key === 'dr' && $trimmed === 'dr') {
                // Bedakan dokter (dr.) dengan Doktor (Dr.)
                $out[] = 'dr.';

                continue;
            }

            if (isset(self::PREFIX_MAP[$key])) {
                $out[] = self::PREFIX_MAP[$key];
            } else {
                $out[] = rtrim($trimmed, '.').'.';
            }
        }

        return $out !== [] ? implode(' ', $out) : null;
    }

    public function formatGelarBelakang(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || $raw === '-') {
            return null;
        }

        // Gabungkan kasus khusus "Amd., Ak" atau "A.Md., Ak" -> "A.Md.Ak."
        $raw = preg_replace('/\bA\.?Md\.?\s*,?\s*Ak\.?\b/i', 'A.Md.Ak.', $raw) ?? $raw;
        // Gabungkan "S.Tr. Kom" -> "S.Tr.Kom"
        $raw = preg_replace('/\b(S\.Tr|A\.Md)\.?\s+([A-Za-z]+)\b/i', '$1.$2', $raw) ?? $raw;

        $parts = preg_split('/\s*,\s*/', $raw) ?: [];
        $formatted = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '' || $part === '-') {
                continue;
            }

            // Cek jika ada dua gelar terpisah spasi tanpa koma (kecuali ASEAN Eng.)
            $keyFull = strtolower(preg_replace('/[^a-zA-Z]/', '', $part) ?? '');
            if (isset(self::SUFFIX_MAP[$keyFull])) {
                $formatted[] = self::SUFFIX_MAP[$keyFull];

                continue;
            }

            // Jika mengandung spasi (mis. "S.Kom M.Kom"), pecah per token
            $subTokens = preg_split('/\s+/', $part) ?: [];
            if (count($subTokens) > 1) {
                $allMatched = true;
                $subOut = [];
                foreach ($subTokens as $st) {
                    $stKey = strtolower(preg_replace('/[^a-zA-Z]/', '', $st) ?? '');
                    if (isset(self::SUFFIX_MAP[$stKey])) {
                        $subOut[] = self::SUFFIX_MAP[$stKey];
                    } else {
                        $allMatched = false;
                        break;
                    }
                }
                if ($allMatched && $subOut !== []) {
                    foreach ($subOut as $s) {
                        $formatted[] = $s;
                    }

                    continue;
                }
            }

            $formatted[] = rtrim($part, '.').'.';
        }

        $formatted = array_values(array_unique($formatted));

        return $formatted !== [] ? implode(', ', $formatted) : null;
    }

    /**
     * Format nama lengkap (yang mungkin memuat gelar depan & belakang di dalam satu string,
     * seperti kolom users.name atau pegawais.nama hasil import).
     */
    public function formatFullName(string $raw): string
    {
        $raw = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
        if ($raw === '') {
            return '';
        }

        // Perbaiki ".," sebelum gelar belakang (mis. "Dr. Muhammad Ropianto., M.Kom")
        $raw = preg_replace('/\.,\s*/', ', ', $raw) ?? $raw;

        // Pisahkan nama utama dengan gelar belakang (setelah koma pertama)
        $commaPos = strpos($raw, ',');
        $beforeComma = $commaPos !== false ? trim(substr($raw, 0, $commaPos)) : $raw;
        $afterComma = $commaPos !== false ? trim(substr($raw, $commaPos + 1)) : '';

        // Ekstrak gelar depan dari awal string sebelum koma
        $prefixes = [];
        $rest = $beforeComma;
        while (true) {
            if (preg_match('/^(Assoc\.?\s*Prof\.?)\s+(.+)$/i', $rest, $m)) {
                $prefixes[] = 'Assoc. Prof.';
                $rest = trim($m[2]);

                continue;
            }
            if (preg_match('/^(Prof\.?|Dr\.?|dr\.?|drg\.?|Ir\.?|Drs\.?|Dra\.?|Hj\.?|H\.)\s+(.+)$/', $rest, $m)) {
                $token = rtrim($m[1], '.');
                $key = strtolower($token);
                if ($key === 'dr' && $token === 'dr') {
                    $prefixes[] = 'dr.';
                } else {
                    $prefixes[] = self::PREFIX_MAP[$key] ?? ($token.'.');
                }
                $rest = trim($m[2]);

                continue;
            }
            break;
        }

        // Rapikan kapitalisasi nama inti jika seluruhnya huruf besar (ALL CAPS)
        $baseName = $this->normalizeBaseNameCase($rest);

        $result = $prefixes !== [] ? implode(' ', $prefixes).' '.$baseName : $baseName;

        if ($afterComma !== '') {
            $formattedSuffix = $this->formatGelarBelakang($afterComma);
            if ($formattedSuffix !== null) {
                $result .= ', '.$formattedSuffix;
            }
        }

        return trim($result);
    }

    /**
     * Normalisasi nama inti (tanpa gelar) untuk deteksi duplikat pegawai secara akurat.
     */
    public function duplicateKey(string $nama): string
    {
        $clean = preg_replace('/^((?:Assoc\.?\s*Prof\.?|Prof\.?|Dr\.?|dr\.?|drg\.?|Ir\.?|Drs\.?|Dra\.?|Hj\.?|H\.)\s*)+/i', '', trim($nama)) ?? $nama;
        $clean = explode(',', $clean)[0];
        $clean = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $clean) ?? $clean;
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? $clean;

        return mb_strtolower($clean);
    }

    private function normalizeBaseNameCase(string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($clean === '') {
            return '';
        }

        // Hanya ubah ke Title Case jika seluruh hurufnya kapital (mis. "AMELIA RACHMI NASUTION" atau "ABD. RAZAK MUHIDIN")
        $lettersOnly = preg_replace('/[^a-zA-Z]/', '', $clean) ?? '';
        if ($lettersOnly !== '' && $lettersOnly === strtoupper($lettersOnly)) {
            $clean = mb_convert_case(mb_strtolower($clean), MB_CASE_TITLE, 'UTF-8');
        }

        return $clean;
    }
}
