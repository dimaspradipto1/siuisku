<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama'])]
class JenisPelanggaran extends Model
{
    protected $table = 'jenis_pelanggarans';

    public function riwayatPelanggarans(): HasMany
    {
        return $this->hasMany(RiwayatPelanggaran::class);
    }
}
