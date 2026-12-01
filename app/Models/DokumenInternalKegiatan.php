<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'dokumen_internal_id',
    'nama_kegiatan',
    'jenis_kegiatan',
    'instansi',
    'tingkat',
    'tanggal_mulai',
    'kategori_kegiatan',
])]
class DokumenInternalKegiatan extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
        ];
    }

    public function dokumenInternal(): BelongsTo
    {
        return $this->belongsTo(DokumenInternal::class);
    }
}
