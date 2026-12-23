<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenjang_pendidikan',
    'gaji_pokok_override',
    'tmt_kerja',
    'status_pajak_id',
    'level_struktural_id',
    'tunjangan_fungsional_dosen_id',
    'sumber_dana_id',
    'status_kawin',
    'jumlah_anak',
    'tunjangan_transport',
    'tunjangan_rumah',
    'potongan_infaq',
    'potongan_kegiatan',
    'potongan_sumbangan',
    'ikut_bpjs',
    'is_active',
])]
class PegawaiPayrollProfile extends Model
{
    protected function casts(): array
    {
        return [
            'gaji_pokok_override' => 'integer',
            'tmt_kerja' => 'date',
            'status_kawin' => 'boolean',
            'jumlah_anak' => 'integer',
            'tunjangan_transport' => 'integer',
            'tunjangan_rumah' => 'integer',
            'potongan_infaq' => 'integer',
            'potongan_kegiatan' => 'integer',
            'potongan_sumbangan' => 'integer',
            'ikut_bpjs' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function statusPajak(): BelongsTo
    {
        return $this->belongsTo(StatusPajak::class);
    }

    public function levelStruktural(): BelongsTo
    {
        return $this->belongsTo(LevelTunjanganStruktural::class, 'level_struktural_id');
    }

    public function tunjanganFungsionalDosen(): BelongsTo
    {
        return $this->belongsTo(TunjanganFungsionalDosen::class, 'tunjangan_fungsional_dosen_id');
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    /**
     * Hitung basic gaji aktif (menggunakan override khusus jika diisi, atau acuan Skala MKG).
     *
     * @return array{nominal: int, sumber: string, mkg_nominal: int, masa_kerja: int}
     */
    public function resolvedBasicGaji(?\Carbon\Carbon $asOf = null, int $maxMasaKerja = 30): array
    {
        $refDate = $asOf ?? now('Asia/Jakarta');
        $masaKerja = 0;
        if ($this->tmt_kerja && $this->tmt_kerja->lte($refDate)) {
            $masaKerja = min($maxMasaKerja, (int) $this->tmt_kerja->diffInYears($refDate));
        }

        $mkgNominal = SkalaGajiPokok::lookupGajiPokok((string) $this->jenjang_pendidikan, $masaKerja);
        $hasOverride = $this->gaji_pokok_override !== null && (int) $this->gaji_pokok_override > 0;

        return [
            'nominal' => $hasOverride ? (int) $this->gaji_pokok_override : $mkgNominal,
            'sumber' => $hasOverride ? 'khusus' : 'mkg',
            'mkg_nominal' => $mkgNominal,
            'masa_kerja' => $masaKerja,
        ];
    }
}
