<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'kategori_ter', 'ptkp_tahunan', 'keterangan', 'is_active'])]
class StatusPajak extends Model
{
    protected function casts(): array
    {
        return [
            'ptkp_tahunan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
