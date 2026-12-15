<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'pegawai_id',
    'jenis_pinjaman_id',
    'tanggal_pinjam',
    'mulai_potong_periode',
    'pokok_pinjaman',
    'tenor_bulan',
    'cicilan_per_bulan',
    'total_terbayar',
    'sisa_pinjaman',
    'status',
    'current_step',
    'total_steps',
    'catatan',
    'dokumen_path',
    'catatan_validasi',
    'validated_by',
    'validated_at',
])]
class PinjamanPegawai extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LUNAS = 'lunas';

    public const STATUSES = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_AKTIF => 'Aktif (Disetujui)',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_LUNAS => 'Lunas',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'pokok_pinjaman' => 'integer',
            'tenor_bulan' => 'integer',
            'cicilan_per_bulan' => 'integer',
            'total_terbayar' => 'integer',
            'sisa_pinjaman' => 'integer',
            'current_step' => 'integer',
            'total_steps' => 'integer',
            'validated_at' => 'datetime',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisPinjaman(): BelongsTo
    {
        return $this->belongsTo(JenisPinjaman::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function approvalLogs(): MorphMany
    {
        return $this->morphMany(PengajuanApprovalLog::class, 'approvable')->orderBy('step_order')->orderBy('id');
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_DIAJUKAN && ($this->total_steps ?? 1) > 1) {
            return 'Diajukan (Tahap '.($this->current_step ?? 1).'/'.$this->total_steps.')';
        }

        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DIAJUKAN => 'bg-primary-subtle text-primary',
            self::STATUS_AKTIF => 'bg-warning-subtle text-warning',
            self::STATUS_LUNAS => 'bg-success-subtle text-success',
            self::STATUS_DITOLAK => 'bg-danger-subtle text-danger',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
