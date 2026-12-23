<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'])]
class HariLibur extends Model
{
    public const KATEGORI_NASIONAL = 'nasional';

    public const KATEGORI_AKADEMIK = 'akademik';

    public const KATEGORI_OPTIONS = [
        self::KATEGORI_NASIONAL => 'Libur Nasional',
        self::KATEGORI_AKADEMIK => 'Libur Akademik',
    ];

    protected $table = 'hari_liburs';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori ?? self::KATEGORI_NASIONAL] ?? 'Libur Nasional';
    }
}
