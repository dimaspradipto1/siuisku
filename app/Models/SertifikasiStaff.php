<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'kategori',
    'nama_sertifikasi',
    'lembaga_penerbit',
    'nomor_sertifikat',
    'tanggal_terbit',
    'tanggal_berlaku_sampai',
    'file_path',
    'file_name',
    'keterangan',
])]
class SertifikasiStaff extends Model
{
    use DeletesStoredFiles;

    protected $table = 'sertifikasi_staffs';

    public const KATEGORI_BNSP = 'bnsp';

    public const KATEGORI_LOKAL = 'lokal';

    public const KATEGORI_OPTIONS = [
        self::KATEGORI_BNSP => 'Sertifikasi BNSP',
        self::KATEGORI_LOKAL => 'Sertifikasi Lokal',
    ];

    /** @return array<int, string> */
    public function storedFileColumns(): array
    {
        return ['file_path'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'tanggal_berlaku_sampai' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function kategoriBadgeClass(): string
    {
        return match ($this->kategori) {
            self::KATEGORI_BNSP => 'bg-primary-subtle text-primary',
            default => 'bg-info-subtle text-info',
        };
    }
}
