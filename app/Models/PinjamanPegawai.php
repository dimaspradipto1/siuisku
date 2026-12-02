<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenis_pinjaman_id',
    'tanggal_pinjam',
    'mulai_potong_periode',
    'pokok_pinjaman',
    'tenor_bulan',
    'cicilan_per_bulan',
    'total_terbayar',
    'sisa_pinjaman',
    'status',
    'catatan',
])]
class PinjamanPegawai extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'pokok_pinjaman' => 'integer',
            'tenor_bulan' => 'integer',
            'cicilan_per_bulan' => 'integer',
            'total_terbayar' => 'integer',
            'sisa_pinjaman' => 'integer',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisPinjaman(): BelongsTo
    {
        return $this->belongsTo(JenisPinjaman::class);
    }
}
