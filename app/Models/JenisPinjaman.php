<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'sumber_pinjaman', 'maks_tenor_bulan', 'denda_per_bulan', 'bunga_persen', 'keterangan', 'is_active'])]
class JenisPinjaman extends Model
{
    protected $table = 'jenis_pinjamans';

    protected function casts(): array
    {
        return [
            'maks_tenor_bulan' => 'integer',
            'denda_per_bulan' => 'integer',
            'bunga_persen' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
