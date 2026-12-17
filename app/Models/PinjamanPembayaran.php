<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pinjaman_pegawai_id',
    'periode_kode',
    'tanggal_bayar',
    'sumber',
    'sumber_keterangan',
    'nominal_insentif_bruto',
    'persen_potongan',
    'nominal_pokok',
    'nominal_denda',
    'total_bayar',
    'catatan',
    'recorded_by',
])]
class PinjamanPembayaran extends Model
{
    public const SUMBER_GAJI = 'gaji';

    public const SUMBER_INSENTIF = 'insentif_panitia';

    public const SUMBER_PELUNASAN = 'pelunasan';

    public const SUMBER_LABELS = [
        self::SUMBER_GAJI => 'Potong Gaji Bulanan',
        self::SUMBER_INSENTIF => 'Potong Insentif Panitia',
        self::SUMBER_PELUNASAN => 'Pelunasan Langsung',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'nominal_insentif_bruto' => 'integer',
            'persen_potongan' => 'float',
            'nominal_pokok' => 'integer',
            'nominal_denda' => 'integer',
            'total_bayar' => 'integer',
        ];
    }

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(PinjamanPegawai::class, 'pinjaman_pegawai_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function sumberLabel(): string
    {
        return self::SUMBER_LABELS[$this->sumber] ?? ucfirst((string) $this->sumber);
    }
}
