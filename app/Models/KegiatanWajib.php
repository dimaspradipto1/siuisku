<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama',
    'tanggal',
    'periode_kode',
    'nominal_potongan',
    'tempat',
    'keterangan',
    'file_undangan',
    'created_by',
])]
class KegiatanWajib extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal_potongan' => 'integer',
        ];
    }

    public static function defaultPeriodeKodeForDate(Carbon $date): string
    {
        $target = $date->day > 25 ? $date->copy()->addMonthNoOverflow() : $date->copy();

        return $target->format('Y-m');
    }

    public function pesertas(): HasMany
    {
        return $this->hasMany(KegiatanWajibPeserta::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
