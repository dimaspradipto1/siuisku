<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'kode',
    'nama',
    'tahun',
    'bulan',
    'tanggal_mulai',
    'tanggal_selesai',
    'tanggal_bayar',
    'sumber_dana_id',
    'status',
    'catatan',
])]
class PeriodePayroll extends Model
{
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'simulasi' => 'Simulasi',
        'disetujui' => 'Disetujui',
        'final' => 'Final (Terkunci)',
        'dibayarkan' => 'Dibayarkan',
    ];

    public const STATUS_BADGES = [
        'draft' => 'bg-secondary-subtle text-secondary',
        'simulasi' => 'bg-info-subtle text-info',
        'disetujui' => 'bg-primary-subtle text-primary',
        'final' => 'bg-warning-subtle text-warning',
        'dibayarkan' => 'bg-success-subtle text-success',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_bayar' => 'date',
        ];
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class, 'periode_payroll_id');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['final', 'dibayarkan'], true);
    }
}
