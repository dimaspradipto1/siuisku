<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'umk_minimum',
    'batas_bruto_maks',
    'kenaikan_berkala_persen',
    'maks_masa_kerja_tahun',
    'tunj_pasangan_persen',
    'tunj_anak_persen',
    'maks_jumlah_anak',
    'tunj_fungsional_tendik_persen',
    'basis_bpjs',
    'jht_pegawai_persen',
    'jp_pegawai_persen',
    'batas_upah_jp',
    'bpjs_kes_pegawai_persen',
    'batas_upah_bpjs_kes',
    'bpjs_kes_staf_tetap',
    'jkk_pemberi_kerja_persen',
    'jkm_pemberi_kerja_persen',
    'bpjs_kes_pemberi_kerja_persen',
    'metode_pph21',
    'potongan_alpa_per_hari',
    'potongan_terlambat_per_kejadian',
    'cutoff_tanggal',
    'penandatangan_slip',
])]
class ParameterPayroll extends Model
{
    protected function casts(): array
    {
        return [
            'umk_minimum' => 'integer',
            'batas_bruto_maks' => 'integer',
            'kenaikan_berkala_persen' => 'float',
            'maks_masa_kerja_tahun' => 'integer',
            'tunj_pasangan_persen' => 'float',
            'tunj_anak_persen' => 'float',
            'maks_jumlah_anak' => 'integer',
            'tunj_fungsional_tendik_persen' => 'float',
            'jht_pegawai_persen' => 'float',
            'jp_pegawai_persen' => 'float',
            'batas_upah_jp' => 'integer',
            'bpjs_kes_pegawai_persen' => 'float',
            'batas_upah_bpjs_kes' => 'integer',
            'bpjs_kes_staf_tetap' => 'integer',
            'jkk_pemberi_kerja_persen' => 'float',
            'jkm_pemberi_kerja_persen' => 'float',
            'bpjs_kes_pemberi_kerja_persen' => 'float',
            'potongan_alpa_per_hari' => 'integer',
            'potongan_terlambat_per_kejadian' => 'integer',
            'cutoff_tanggal' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'umk_minimum' => 5357982,
            'batas_bruto_maks' => 15000000,
            'kenaikan_berkala_persen' => 2.00,
            'maks_masa_kerja_tahun' => 30,
            'tunj_pasangan_persen' => 10.00,
            'tunj_anak_persen' => 2.00,
            'maks_jumlah_anak' => 2,
            'tunj_fungsional_tendik_persen' => 2.00,
            'basis_bpjs' => 'gp_tunjangan_tetap',
            'jht_pegawai_persen' => 2.00,
            'jp_pegawai_persen' => 1.00,
            'batas_upah_jp' => 11086300,
            'bpjs_kes_pegawai_persen' => 1.00,
            'batas_upah_bpjs_kes' => 12000000,
            'bpjs_kes_staf_tetap' => 45000,
            'jkk_pemberi_kerja_persen' => 0.24,
            'jkm_pemberi_kerja_persen' => 0.30,
            'bpjs_kes_pemberi_kerja_persen' => 4.00,
            'metode_pph21' => 'gross',
            'potongan_alpa_per_hari' => 100000,
            'potongan_terlambat_per_kejadian' => 25000,
            'cutoff_tanggal' => 25,
            'penandatangan_slip' => 'Maya Novitasari, S.KOM., MM',
        ]);
    }
}
