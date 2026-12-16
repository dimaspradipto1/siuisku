<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'scope', 'deskripsi'])]
class Role extends Model
{
    public const HIERARCHY_ORDER = [
        'super_admin' => 1,
        'pimpinan_universitas' => 2,
        'pimpinan_fakultas' => 3,
        'kepala_lembaga' => 4,
        'kabid_sdm' => 5,
        'kepala_bidang' => 6,
        'pimpinan_prodi' => 7,
        'keuangan_bauk' => 8,
        'admin_kepegawaian' => 9,
        'operator_sdm' => 10,
        'staff_kepegawaian' => 11,
        'dosen' => 12,
        'staff' => 13,
    ];

    /**
     * Urutkan role dari level tertinggi hingga terendah sesuai hierarki OTK.
     *
     * @param  Builder<Role>  $query
     * @return Builder<Role>
     */
    public function scopeOrderedByLevel(Builder $query): Builder
    {
        $cases = [];
        foreach (self::HIERARCHY_ORDER as $kode => $rank) {
            $cases[] = "WHEN '{$kode}' THEN {$rank}";
        }

        return $query
            ->orderByRaw('CASE kode '.implode(' ', $cases).' ELSE 99 END')
            ->orderBy('nama');
    }
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function scopeLabel(): string
    {
        return match ($this->scope) {
            'universitas' => 'Seluruh Universitas',
            'unit' => 'Unit Kerja & Sub-Unit (OTK)',
            default => 'Data Pribadi (Self)',
        };
    }
}
