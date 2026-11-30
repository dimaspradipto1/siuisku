<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingKehadiran extends Model
{
    protected $table = 'setting_kehadirans';

    protected $fillable = [
        'berlaku_keterlambatan',
        'toleransi_terlambat',
        'berlaku_pulang_cepat',
        'toleransi_pulang_cepat',
        'wajib_foto',
        'wajib_rencana_kegiatan',
        'wajib_realisasi_kegiatan',
        'wajib_presensi_lokasi',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_keterlambatan' => 'boolean',
            'toleransi_terlambat' => 'integer',
            'berlaku_pulang_cepat' => 'boolean',
            'toleransi_pulang_cepat' => 'integer',
            'wajib_foto' => 'boolean',
            'wajib_rencana_kegiatan' => 'boolean',
            'wajib_realisasi_kegiatan' => 'boolean',
            'wajib_presensi_lokasi' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'berlaku_keterlambatan' => true,
            'toleransi_terlambat' => 10,
            'berlaku_pulang_cepat' => true,
            'toleransi_pulang_cepat' => 10,
            'wajib_foto' => true,
            'wajib_rencana_kegiatan' => true,
            'wajib_realisasi_kegiatan' => true,
            'wajib_presensi_lokasi' => false,
        ]);
    }
}
