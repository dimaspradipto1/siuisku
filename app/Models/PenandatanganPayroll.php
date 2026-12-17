<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'pegawai_id',
    'user_id',
    'nama',
    'jabatan',
    'ttd_path',
    'is_default',
    'is_active',
])]
class PenandatanganPayroll extends Model
{
    use DeletesStoredFiles;

    /** @return array<int, string> */
    public function storedFileColumns(): array
    {
        return ['ttd_path'];
    }
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function activeDefault(): ?self
    {
        if (! Schema::hasTable('penandatangan_payrolls')) {
            return null;
        }

        return static::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }
}
