<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kegiatan_wajib_id',
    'pegawai_id',
    'status',
    'nominal_potongan',
    'potongan_pegawai_id',
    'keterangan',
    'created_by',
])]
class KegiatanWajibPeserta extends Model
{
    public const STATUS_TANPA_KETERANGAN = 'tanpa_keterangan';

    public const STATUS_IZIN = 'izin';

    public const STATUS_OPTIONS = [
        self::STATUS_TANPA_KETERANGAN => 'Tidak Hadir (Kena Potong)',
        self::STATUS_IZIN => 'Izin / Sakit (Bebas Potong)',
    ];

    protected function casts(): array
    {
        return [
            'nominal_potongan' => 'integer',
        ];
    }

    public function kegiatanWajib(): BelongsTo
    {
        return $this->belongsTo(KegiatanWajib::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function potonganPegawai(): BelongsTo
    {
        return $this->belongsTo(PotonganPegawai::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return $this->status === self::STATUS_TANPA_KETERANGAN
            ? 'bg-danger-subtle text-danger'
            : 'bg-info-subtle text-info';
    }
}
