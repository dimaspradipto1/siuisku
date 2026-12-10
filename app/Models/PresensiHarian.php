<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiHarian extends Model
{
    protected $fillable = [
        'pegawai_id',
        'nip',
        'nama_pegawai',
        'tanggal',
        'jenis_kehadiran_id',
        'jam_datang',
        'jam_pulang',
        'keterangan',
        'verifikasi',
        'tipe_absensi',
        'jabatan',
        'kantor',
        'foto_masuk_path',
        'foto_pulang_path',
        'rencana_pekerjaan',
        'realisasi_pekerjaan',
        'berkas_path',
        'lokasi_nama',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function jenisKehadiran(): BelongsTo
    {
        return $this->belongsTo(JenisKehadiran::class);
    }
}
