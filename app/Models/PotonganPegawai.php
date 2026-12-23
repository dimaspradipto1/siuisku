<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'kategori',
    'nama_potongan',
    'nominal',
    'bersifat_rutin',
    'periode_kode',
    'is_active',
    'keterangan',
    'created_by',
])]
class PotonganPegawai extends Model
{
    public const KATEGORI_KEGIATAN = 'kegiatan';

    public const KATEGORI_SUMBANGAN = 'sumbangan';

    public const KATEGORI_LAIN = 'potongan_lain';

    public const KATEGORI_OPTIONS = [
        self::KATEGORI_KEGIATAN => 'Potongan Kegiatan',
        self::KATEGORI_SUMBANGAN => 'Sumbangan',
        self::KATEGORI_LAIN => 'Potongan Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'bersifat_rutin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function kategoriBadgeClass(): string
    {
        return match ($this->kategori) {
            self::KATEGORI_KEGIATAN => 'bg-primary-subtle text-primary',
            self::KATEGORI_SUMBANGAN => 'bg-success-subtle text-success',
            default => 'bg-warning-subtle text-warning',
        };
    }
}
