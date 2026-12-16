<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'nidn',
        'nuptk',
        'nama',
        'gelar_depan',
        'gelar_belakang',
        'tentang_dosen',
        'jenis_kelamin',
        'agama_id',
        'tempat_lahir',
        'tanggal_lahir',
        'status_pernikahan_id',
        'foto_path',
        'unit_kerja_id',
        'status_aktif_id',
        'hubungan_kerja_id',
        'email_perguruan_tinggi',
        'no_akun_finger',
        'atasan_pegawai_id',
        'jabatan_struktural_id',
        'jabatan_fungsional_id',
        'klasifikasi_sdm_id',
        'no_sertifikasi',
        'file_sertifikasi_dosen',
        'alamat_provinsi_id',
        'alamat_kabupaten_kota_id',
        'alamat_kecamatan_id',
        'alamat_jalan',
        'kode_pos',
        'jarak_rumah_km',
        'no_telepon',
        'no_telepon_kantor',
        'no_hp_utama',
        'kepemilikan_no_hp_utama',
        'email_pribadi',
        'no_ktp',
        'no_kk',
        'negara_id',
        'ktp_provinsi_id',
        'ktp_kabupaten_kota_id',
        'ktp_kecamatan_id',
        'alamat_ktp',
        'kode_pos_ktp',
        'suku_id',
        'file_ktp',
        'file_kk',
        'bank_id',
        'no_rekening',
        'atas_nama_rekening',
        'cabang_bank',
        'file_rekening',
        'karpeg',
        'file_karpeg',
        'npwp',
        'file_npwp',
        'no_bpjs',
        'no_bpjs_ketenagakerjaan',
        'no_bpjs_pensiun',
        'file_bpjs',
        'file_bpjs_ketenagakerjaan',
        'file_bpjs_pensiun',
        'golongan_darah_id',
        'tinggi_badan_cm',
        'berat_badan_kg',
        'file_tanda_tangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'jarak_rumah_km' => 'decimal:2',
            'tinggi_badan_cm' => 'integer',
            'berat_badan_kg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agama(): BelongsTo
    {
        return $this->belongsTo(Agama::class);
    }

    public function statusPernikahan(): BelongsTo
    {
        return $this->belongsTo(StatusPernikahan::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    /**
     * Filter pegawai yang termasuk dalam daftar unit kerja tertentu,
     * baik melalui pegawais.unit_kerja_id, homebase_id, maupun plotting unit di user_roles.
     *
     * @param  array<int, int>  $unitIds
     */
    public function scopeInUnitKerjaIds(Builder $query, array $unitIds): Builder
    {
        if ($unitIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($unitIds): void {
            $q->whereIn('pegawais.unit_kerja_id', $unitIds)
                ->orWhereHas('user.userRoles', fn (Builder $ur) => $ur->whereIn('unit_kerja_id', $unitIds));
        });
    }

    /**
     * Cek apakah pegawai ini berada di salah satu unit kerja (via unit_kerja_id atau user_roles).
     *
     * @param  array<int, int>  $unitIds
     */
    public function belongsToAnyUnitKerja(array $unitIds): bool
    {
        if ($unitIds === []) {
            return false;
        }

        if ($this->unit_kerja_id && in_array((int) $this->unit_kerja_id, $unitIds, true)) {
            return true;
        }

        if ($this->user_id) {
            return $this->user()
                ->whereHas('userRoles', fn (Builder $ur) => $ur->whereIn('unit_kerja_id', $unitIds))
                ->exists();
        }

        return false;
    }

    /**
     * Nama unit kerja pegawai, dengan fallback ke plotting unit pada user_roles
     * jika pegawais.unit_kerja_id masih kosong.
     */
    public function displayUnitName(): string
    {
        if ($this->unitKerja?->nama) {
            return $this->unitKerja->nama;
        }

        if ($this->user_id) {
            $userRoles = $this->relationLoaded('user') && $this->user?->relationLoaded('userRoles')
                ? $this->user->userRoles
                : $this->user?->userRoles()->with('unitKerja:id,nama')->get();

            $unitNama = $userRoles?->first(fn ($ur) => $ur->unitKerja?->nama !== null)?->unitKerja?->nama;
            if ($unitNama) {
                return $unitNama;
            }
        }

        return '-';
    }

    public function statusAktif(): BelongsTo
    {
        return $this->belongsTo(StatusAktif::class);
    }

    public function hubunganKerja(): BelongsTo
    {
        return $this->belongsTo(HubunganKerja::class);
    }

    public function jabatanStruktural(): BelongsTo
    {
        return $this->belongsTo(JabatanStruktural::class);
    }

    public function jabatanFungsional(): BelongsTo
    {
        return $this->belongsTo(JabatanFungsional::class);
    }

    public function klasifikasiSdm(): BelongsTo
    {
        return $this->belongsTo(KlasifikasiSdm::class);
    }

    public function atasanPegawai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'atasan_pegawai_id');
    }

    public function bawahans(): HasMany
    {
        return $this->hasMany(self::class, 'atasan_pegawai_id');
    }

    public function alamatProvinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'alamat_provinsi_id');
    }

    public function alamatKabupatenKota(): BelongsTo
    {
        return $this->belongsTo(KabupatenKota::class, 'alamat_kabupaten_kota_id');
    }

    public function alamatKecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'alamat_kecamatan_id');
    }

    public function negara(): BelongsTo
    {
        return $this->belongsTo(Negara::class);
    }

    public function ktpProvinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'ktp_provinsi_id');
    }

    public function ktpKabupatenKota(): BelongsTo
    {
        return $this->belongsTo(KabupatenKota::class, 'ktp_kabupaten_kota_id');
    }

    public function ktpKecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'ktp_kecamatan_id');
    }

    public function suku(): BelongsTo
    {
        return $this->belongsTo(Suku::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function golonganDarah(): BelongsTo
    {
        return $this->belongsTo(GolonganDarah::class);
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

    public function currentHomebase(): HasOne
    {
        return $this->hasOne(RiwayatHomebase::class)
            ->ofMany(
                ['tmt_tugas' => 'max', 'id' => 'max'],
                fn (Builder $query) => $query->where('status', RiwayatHomebase::STATUS_DISETUJUI),
            );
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

    public function pengajuanCutis(): HasMany
    {
        return $this->hasMany(PengajuanCuti::class);
    }

    public function pengajuanIzins(): HasMany
    {
        return $this->hasMany(PengajuanIzin::class);
    }

    public function presensiHarians(): HasMany
    {
        return $this->hasMany(PresensiHarian::class);
    }

    public function presensiMesins(): HasMany
    {
        return $this->hasMany(PresensiMesin::class);
    }

    public function jatahCutis(): HasMany
    {
        return $this->hasMany(JatahCuti::class);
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

    public function hasDependentRecords(): bool
    {
        return $this->riwayats()->exists()
            || $this->keluargas()->exists()
            || $this->riwayatHomebases()->exists()
            || $this->riwayatPangkats()->exists()
            || $this->riwayatKlasifikasiSdms()->exists()
            || $this->riwayatJabatanFungsionals()->exists()
            || $this->riwayatJabatanStrukturals()->exists()
            || $this->riwayatHubunganKerjas()->exists()
            || $this->riwayatPendidikanFormals()->exists()
            || $this->riwayatDiklats()->exists()
            || $this->riwayatPekerjaans()->exists()
            || $this->riwayatPenghargaans()->exists()
            || $this->riwayatPelanggarans()->exists()
            || $this->dokumenInternals()->exists()
            || $this->pengajuanCutis()->exists()
            || $this->pengajuanIzins()->exists()
            || $this->presensiHarians()->exists()
            || $this->presensiMesins()->exists()
            || $this->jatahCutis()->exists()
            || $this->bawahans()->exists();
    }

    /**
     * Hapus pegawai beserta seluruh data turunan (riwayat, cuti, izin, kehadiran, payroll)
     * secara aman di dalam transaksi database agar tidak terbentur foreign key restrict.
     */
    public function purgeWithDependentRecords(): void
    {
        $this->bawahans()->update(['atasan_pegawai_id' => null]);
        $this->dokumenInternals()->detach();

        if (\Illuminate\Support\Facades\Schema::hasTable('dokumen_internals')) {
            \Illuminate\Support\Facades\DB::table('dokumen_internals')
                ->where('pejabat_penetap_id', $this->id)
                ->update(['pejabat_penetap_id' => null]);
            \Illuminate\Support\Facades\DB::table('dokumen_internals')
                ->where('validator_id', $this->id)
                ->update(['validator_id' => null]);
        }

        $this->pengajuanCutis()->delete();
        $this->pengajuanIzins()->delete();
        $this->jatahCutis()->delete();
        $this->presensiHarians()->delete();
        $this->presensiMesins()->delete();
        $this->riwayats()->delete();
        $this->keluargas()->delete();
        $this->riwayatHomebases()->delete();
        $this->riwayatPangkats()->delete();
        $this->riwayatKlasifikasiSdms()->delete();
        $this->riwayatJabatanFungsionals()->delete();
        $this->riwayatJabatanStrukturals()->delete();
        $this->riwayatHubunganKerjas()->delete();
        $this->riwayatPendidikanFormals()->delete();
        $this->riwayatDiklats()->delete();
        $this->riwayatPekerjaans()->delete();
        $this->riwayatPenghargaans()->delete();
        $this->riwayatPelanggarans()->delete();

        foreach (['pinjaman_pegawais', 'payroll_items', 'pegawai_payroll_profiles'] as $table) {
            if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                \Illuminate\Support\Facades\DB::table($table)->where('pegawai_id', $this->id)->delete();
            }
        }

        $this->delete();
    }
}
