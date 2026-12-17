<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'no_dokumen',
    'nama_dokumen',
    'uraian_singkat',
    'url_dokumen',
    'tanggal_dokumen',
    'jenis_dokumen',
    'menu_referensi',
    'status_dokumen',
    'tingkat',
    'pejabat_penetap_id',
    'validator_id',
    'file_path',
    'file_name',
])]
class DokumenInternal extends Model
{
    use DeletesStoredFiles;

    /** @return array<int, string> */
    public function storedFileColumns(): array
    {
        return ['file_path'];
    }
    public const JENIS_DOKUMEN = [
        'Surat Keputusan',
        'Surat Tugas',
        'Sertifikat',
        'Lainnya',
    ];

    public const MENU_REFERENSI = [
        'Pengajaran',
        'Penelitian',
        'Pengabdian',
        'Penunjang Lain',
        'Lainnya',
    ];

    public const STATUS_DOKUMEN = [
        'Baru',
        'Dalam Proses',
        'Disetujui',
        'Ditolak',
    ];

    public const TINGKAT = [
        'Universitas',
        'Lokal',
        'Regional',
        'Nasional',
        'Internasional',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dokumen' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pejabatPenetap(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pejabat_penetap_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'validator_id');
    }

    public function penerimas(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'dokumen_internal_pegawais')
            ->withPivot(['peran', 'kum'])
            ->withTimestamps();
    }

    public function kegiatans(): HasMany
    {
        return $this->hasMany(DokumenInternalKegiatan::class);
    }
}
