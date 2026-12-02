<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['jenjang_pendidikan', 'masa_kerja_tahun', 'gaji_pokok', 'is_active'])]
class SkalaGajiPokok extends Model
{
    public const JENJANG_LIST = ['SMA/SMK', 'D3', 'S1', 'S2', 'S3'];

    protected function casts(): array
    {
        return [
            'masa_kerja_tahun' => 'integer',
            'gaji_pokok' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function lookupGajiPokok(string $jenjang, int $masaKerjaTahun): int
    {
        $clamped = max(0, min(30, $masaKerjaTahun));
        $bucket = (int) (floor($clamped / 2) * 2);

        $row = static::query()
            ->where('jenjang_pendidikan', $jenjang)
            ->where('masa_kerja_tahun', '<=', $bucket)
            ->where('is_active', true)
            ->orderByDesc('masa_kerja_tahun')
            ->first();

        return $row ? (int) $row->gaji_pokok : 0;
    }
}
