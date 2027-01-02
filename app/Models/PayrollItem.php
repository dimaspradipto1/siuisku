<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable([
    'periode_payroll_id',
    'pegawai_id',
    'sumber_dana_id',
    'nip',
    'nama_pegawai',
    'unit_kerja_nama',
    'jabatan_nama',
    'jabfung_golongan',
    'jenjang_pendidikan',
    'masa_kerja_tahun',
    'status_pajak_kode',
    'kategori_ter',
    'level_struktural',
    'gaji_pokok',
    'tunjangan_struktural',
    'tunjangan_fungsional',
    'tunjangan_pasangan',
    'tunjangan_anak',
    'tunjangan_keluarga',
    'tunjangan_transport',
    'tunjangan_rumah',
    'insentif',
    'penghasilan_bruto',
    'premi_jkk_pemberi_kerja',
    'premi_jkm_pemberi_kerja',
    'bpjs_kes_pemberi_kerja',
    'bruto_pph21',
    'iuran_jht',
    'iuran_jp',
    'iuran_bpjs_kes',
    'tarif_ter_persen',
    'pph21',
    'potongan_pengajian',
    'potongan_kegiatan',
    'potongan_sumbangan',
    'potongan_infaq',
    'hari_alpa',
    'kali_terlambat',
    'potongan_kehadiran',
    'potongan_pinjaman_bank',
    'potongan_pinjaman_yayasan',
    'potongan_lainnya',
    'total_potongan',
    'take_home_pay',
    'peringatan_umk',
    'catatan',
    'verification_token',
])]
class PayrollItem extends Model
{
    protected function casts(): array
    {
        return [
            'masa_kerja_tahun' => 'integer',
            'level_struktural' => 'integer',
            'gaji_pokok' => 'integer',
            'tunjangan_struktural' => 'integer',
            'tunjangan_fungsional' => 'integer',
            'tunjangan_pasangan' => 'integer',
            'tunjangan_anak' => 'integer',
            'tunjangan_keluarga' => 'integer',
            'tunjangan_transport' => 'integer',
            'tunjangan_rumah' => 'integer',
            'insentif' => 'integer',
            'penghasilan_bruto' => 'integer',
            'premi_jkk_pemberi_kerja' => 'integer',
            'premi_jkm_pemberi_kerja' => 'integer',
            'bpjs_kes_pemberi_kerja' => 'integer',
            'bruto_pph21' => 'integer',
            'iuran_jht' => 'integer',
            'iuran_jp' => 'integer',
            'iuran_bpjs_kes' => 'integer',
            'tarif_ter_persen' => 'float',
            'pph21' => 'integer',
            'potongan_pengajian' => 'integer',
            'potongan_kegiatan' => 'integer',
            'potongan_sumbangan' => 'integer',
            'potongan_infaq' => 'integer',
            'hari_alpa' => 'integer',
            'kali_terlambat' => 'integer',
            'potongan_kehadiran' => 'integer',
            'potongan_pinjaman_bank' => 'integer',
            'potongan_pinjaman_yayasan' => 'integer',
            'potongan_lainnya' => 'integer',
            'total_potongan' => 'integer',
            'take_home_pay' => 'integer',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePayroll::class, 'periode_payroll_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class);
    }

    public function ensureVerificationToken(): string
    {
        if (filled($this->verification_token)) {
            return (string) $this->verification_token;
        }

        $token = Str::random(40);
        if (Schema::hasColumn($this->getTable(), 'verification_token')) {
            $this->forceFill(['verification_token' => $token])->saveQuietly();
        }

        return $token;
    }
}
