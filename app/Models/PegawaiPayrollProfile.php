<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenjang_pendidikan',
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
    'ikut_bpjs',
    'is_active',
])]
class PegawaiPayrollProfile extends Model
{
    protected function casts(): array
    {
        return [
            'tmt_kerja' => 'date',
            'status_kawin' => 'boolean',
            'jumlah_anak' => 'integer',
            'tunjangan_transport' => 'integer',
            'tunjangan_rumah' => 'integer',
            'potongan_infaq' => 'integer',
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
}
