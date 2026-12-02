<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'cakupan', 'tipe_nilai', 'nilai', 'keterangan', 'is_active'])]
class PotonganRutin extends Model
{
    protected function casts(): array
    {
        return [
            'nilai' => 'float',
            'is_active' => 'boolean',
        ];
    }
}
