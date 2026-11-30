<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiMesin extends Model
{
    protected $fillable = [
        'pegawai_id',
        'cloud_id',
        'finger_id',
        'nama_pegawai',
        'tanggal_absensi',
        'jam_absensi',
        'verifikasi',
        'tipe_absensi',
        'jabatan',
        'kantor',
        'source_hash',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_absensi' => 'date:Y-m-d',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
