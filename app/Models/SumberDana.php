<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode', 'nama', 'metode_pembayaran', 'nama_bank', 'no_rekening', 'atas_nama', 'keterangan', 'is_active'])]
class SumberDana extends Model
{
    public const METODE_LABELS = [
        'transfer_bank' => 'Transfer Bank',
        'tunai' => 'Tunai',
        'campuran' => 'Campuran',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
