<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'modul_id', 'role_id', 'unit_kerja_id', 'jenis_jabatan_struktural_id'])]
class UserRole extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function modul(): BelongsTo
    {
        return $this->belongsTo(Modul::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function jenisJabatanStruktural(): BelongsTo
    {
        return $this->belongsTo(JenisJabatanStruktural::class);
    }

    public function displayTitle(): string
    {
        $roleKode = $this->role?->kode;

        // Role mandiri (Staff/Dosen) & role fungsional spesifik selalu tampilkan nama rolenya
        // agar tidak tampil ganda dengan jabatan struktural pada user multi-role.
        if (in_array($roleKode, ['staff', 'dosen', 'keuangan_bauk', 'operator_sdm', 'staff_kepegawaian', 'admin_kepegawaian', 'super_admin'], true)) {
            return $this->role?->nama ?? 'Staff';
        }

        return $this->jenisJabatanStruktural?->nama
            ?? $this->role?->nama
            ?? 'Staff';
    }

    public function displayUnit(): string
    {
        return $this->unitKerja?->nama ?? 'Universitas Ibnu Sina';
    }
}
