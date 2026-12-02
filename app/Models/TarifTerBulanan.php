<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kategori_ter', 'batas_bawah', 'batas_atas', 'tarif_persen'])]
class TarifTerBulanan extends Model
{
    protected function casts(): array
    {
        return [
            'batas_bawah' => 'integer',
            'batas_atas' => 'integer',
            'tarif_persen' => 'float',
        ];
    }

    public static function lookupTarif(string $kategoriTer, int|float $brutoBulanan): float
    {
        $row = static::query()
            ->where('kategori_ter', strtoupper($kategoriTer))
            ->where('batas_bawah', '<=', $brutoBulanan)
            ->orderByDesc('batas_bawah')
            ->first();

        return $row ? (float) $row->tarif_persen : 0.0;
    }
}
