<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'nidn',
        'nama',
        'unit_kerja_id',
        'status_aktif_id',
        'hubungan_kerja_id',
        'jabatan_fungsional_id',
        'klasifikasi_sdm_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function statusAktif(): BelongsTo
    {
        return $this->belongsTo(StatusAktif::class);
    }

    public function hubunganKerja(): BelongsTo
    {
        return $this->belongsTo(HubunganKerja::class);
    }

    public function jabatanFungsional(): BelongsTo
    {
        return $this->belongsTo(JabatanFungsional::class);
    }

    public function klasifikasiSdm(): BelongsTo
    {
        return $this->belongsTo(KlasifikasiSdm::class);
    }

    public function riwayats(): HasMany
    {
        return $this->hasMany(RiwayatPegawai::class);
    }

    public function keluargas(): HasMany
    {
        return $this->hasMany(KeluargaPegawai::class);
    }

    public function riwayatHomebases(): HasMany
    {
        return $this->hasMany(RiwayatHomebase::class);
    }

    public function riwayatPangkats(): HasMany
    {
        return $this->hasMany(RiwayatPangkat::class);
    }

    public function riwayatKlasifikasiSdms(): HasMany
    {
        return $this->hasMany(RiwayatKlasifikasiSdm::class);
    }

    public function riwayatJabatanFungsionals(): HasMany
    {
        return $this->hasMany(RiwayatJabatanFungsional::class);
    }

    public function riwayatJabatanStrukturals(): HasMany
    {
        return $this->hasMany(RiwayatJabatanStruktural::class);
    }

    public function riwayatHubunganKerjas(): HasMany
    {
        return $this->hasMany(RiwayatHubunganKerja::class);
    }

    public function riwayatPendidikanFormals(): HasMany
    {
        return $this->hasMany(RiwayatPendidikanFormal::class);
    }

    public function riwayatDiklats(): HasMany
    {
        return $this->hasMany(RiwayatDiklat::class);
    }

    public function riwayatPekerjaans(): HasMany
    {
        return $this->hasMany(RiwayatPekerjaan::class);
    }

    public function riwayatPenghargaans(): HasMany
    {
        return $this->hasMany(RiwayatPenghargaan::class);
    }

    public function riwayatPelanggarans(): HasMany
    {
        return $this->hasMany(RiwayatPelanggaran::class);
    }

    public function dokumenInternals(): BelongsToMany
    {
        return $this->belongsToMany(DokumenInternal::class, 'dokumen_internal_pegawais')
            ->withPivot(['peran', 'kum'])
            ->withTimestamps();
    }

    public function getLabelAttribute(): string
    {
        return "{$this->nip} - {$this->nama}";
    }
}
