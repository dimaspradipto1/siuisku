<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtkSetting extends Model
{
    protected $table = 'otk_settings';

    protected $fillable = [
        'judul',
        'subjudul',
    ];

    public static function current(): self
    {
        return self::query()->first() ?? self::create([
            'judul' => 'NAMA-NAMA PENEMPATAN ORGANISASI DAN TATA KERJA (OTK)',
            'subjudul' => 'UNIVERSITAS IBNU SINA TAHUN 2024 - 2029',
        ]);
    }
}
