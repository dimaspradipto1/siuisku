<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['level', 'nama', 'tunjangan_bulanan', 'koefisien_fungsional', 'cakupan_jabatan', 'is_active'])]
class LevelTunjanganStruktural extends Model
{
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'tunjangan_bulanan' => 'integer',
            'koefisien_fungsional' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
