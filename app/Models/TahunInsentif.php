<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'tahun',
    'is_active',
    'keterangan',
])]
class TahunInsentif extends Model
{
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Pastikan tahun tercatat di master tahun_insentifs (default aktif).
     */
    public static function ensureYear(int $tahun): void
    {
        if ($tahun < 2000 || $tahun > 2100 || ! Schema::hasTable('tahun_insentifs')) {
            return;
        }

        self::firstOrCreate(
            ['tahun' => $tahun],
            ['is_active' => true]
        );
    }

    /**
     * Daftar tahun yang aktif untuk tampilan Portal Staff.
     *
     * @return array<int, int>
     */
    public static function activeYears(): array
    {
        if (! Schema::hasTable('tahun_insentifs')) {
            return [];
        }

        return self::query()
            ->where('is_active', true)
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->all();
    }
}
