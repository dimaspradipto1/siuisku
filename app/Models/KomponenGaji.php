<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode',
    'nama',
    'jenis',
    'sifat',
    'metode_hitung',
    'nilai_default',
    'kena_pajak',
    'masuk_bpjs',
    'urutan',
    'keterangan',
    'is_active',
])]
class KomponenGaji extends Model
{
    public const METODE_LABELS = [
        'skala_gp' => 'Skala GP (MKG)',
        'persentase' => 'Persentase (%)',
        'nominal_tetap' => 'Nominal Tetap',
        'rumus_sistem' => 'Rumus Sistem',
        'manual' => 'Input Manual',
    ];

    protected function casts(): array
    {
        return [
            'nilai_default' => 'float',
            'kena_pajak' => 'boolean',
            'masuk_bpjs' => 'boolean',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
