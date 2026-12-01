<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama'])]
class JenisPenghargaan extends Model
{
    protected $table = 'jenis_penghargaans';

    public function riwayatPenghargaans(): HasMany
    {
        return $this->hasMany(RiwayatPenghargaan::class);
    }
}
