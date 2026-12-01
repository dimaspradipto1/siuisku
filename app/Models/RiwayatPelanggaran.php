<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenis_pelanggaran_id',
    'tanggal_pelanggaran',
    'no_sk',
    'tanggal_sk',
    'keterangan',
    'file_pelanggaran',
])]
class RiwayatPelanggaran extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_pelanggaran' => 'date',
            'tanggal_sk' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisPelanggaran(): BelongsTo
    {
        return $this->belongsTo(JenisPelanggaran::class);
    }
}
