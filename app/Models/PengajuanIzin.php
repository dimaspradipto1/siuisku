<?php

namespace App\Models;

use Database\Factories\PengajuanIzinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'jenis_izin_id',
    'periode_cuti_id',
    'tanggal_mulai',
    'tanggal_selesai',
    'lama_izin',
    'keterangan',
    'dokumen_path',
    'potong_cuti',
    'status',
    'catatan_validasi',
    'validated_by',
    'validated_at',
])]
class PengajuanIzin extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    /** @use HasFactory<PengajuanIzinFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'lama_izin' => 'integer',
            'potong_cuti' => 'boolean',
            'validated_at' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisIzin(): BelongsTo
    {
        return $this->belongsTo(JenisIzin::class);
    }

    public function periodeCuti(): BelongsTo
    {
        return $this->belongsTo(PeriodeCuti::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIAJUKAN => 'bg-primary-subtle text-primary',
            self::STATUS_DISETUJUI => 'bg-success-subtle text-success',
            self::STATUS_DITOLAK => 'bg-danger-subtle text-danger',
            self::STATUS_DIBATALKAN => 'bg-secondary-subtle text-secondary',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
