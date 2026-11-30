<?php

namespace Database\Seeders;

use App\Models\GedungPresensi;
use App\Models\SettingKehadiran;
use Illuminate\Database\Seeder;

class SettingKehadiranSeeder extends Seeder
{
    public function run(): void
    {
        SettingKehadiran::current();

        GedungPresensi::updateOrCreate(
            ['nama_gedung' => 'Universitas Ibnu Sina'],
            [
                'latitude' => '1.1454969725440380',
                'longitude' => '104.0157906903628800',
                'radius_presensi' => 200.00,
            ],
        );
    }
}
