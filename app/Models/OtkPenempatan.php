<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtkPenempatan extends Model
{
    protected $table = 'otk_penempatans';

    protected $fillable = [
        'group_no',
        'unit_label',
        'tanggung_jawab',
        'koordinasi',
        'unsur_pelaksana',
        'jabatan_label',
        'user_id',
        'atasan_user_id',
        'unit_kerja_id',
        'jenis_jabatan_struktural_id',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'group_no' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atasan_user_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function jenisJabatanStruktural(): BelongsTo
    {
        return $this->belongsTo(JenisJabatanStruktural::class);
    }
}
