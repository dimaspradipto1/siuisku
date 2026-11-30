<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GedungPresensi extends Model
{
    protected $table = 'gedung_presensis';

    protected $fillable = [
        'nama_gedung',
        'latitude',
        'longitude',
        'radius_presensi',
    ];

    protected function casts(): array
    {
        return [
            'radius_presensi' => 'decimal:2',
        ];
    }
}
