<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenis_penghargaan_id',
    'tanggal_penghargaan',
    'nama_penghargaan',
    'no_sk',
    'tanggal_sk',
    'keterangan',
    'file_penghargaan',
])]
class RiwayatPenghargaan extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_penghargaan' => 'date',
            'tanggal_sk' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisPenghargaan(): BelongsTo
    {
        return $this->belongsTo(JenisPenghargaan::class);
    }
}
