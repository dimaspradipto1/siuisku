<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id',
    'nama_kegiatan',
    'jabatan_panitia',
    'periode_kode',
    'tanggal_cair',
    'nominal_bruto',
    'persen_potongan_pinjaman',
    'potongan_pinjaman',
    'nominal_bersih',
    'pinjaman_pegawai_id',
    'pinjaman_pembayaran_id',
    'status',
    'catatan',
    'created_by',
])]
class InsentifPanitia extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_DICAIRKAN = 'dicairkan';

    protected function casts(): array
    {
        return [
            'tanggal_cair' => 'date',
            'nominal_bruto' => 'integer',
            'persen_potongan_pinjaman' => 'float',
            'potongan_pinjaman' => 'integer',
            'nominal_bersih' => 'integer',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function pinjamanPegawai(): BelongsTo
    {
        return $this->belongsTo(PinjamanPegawai::class);
    }

    public function pinjamanPembayaran(): BelongsTo
    {
        return $this->belongsTo(PinjamanPembayaran::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
