<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'tunjangan_dasar', 'urutan', 'is_active'])]
class TunjanganFungsionalDosen extends Model
{
    protected function casts(): array
    {
        return [
            'tunjangan_dasar' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
