<?php

namespace Database\Factories;

use App\Models\PengajuanIzin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengajuanIzin>
 */
class PengajuanIzinFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pegawai_id' => null,
            'jenis_izin_id' => null,
            'periode_cuti_id' => null,
            'tanggal_mulai' => now()->startOfWeek()->toDateString(),
            'tanggal_selesai' => now()->startOfWeek()->toDateString(),
            'lama_izin' => 1,
            'keterangan' => fake()->sentence(),
            'potong_cuti' => false,
            'status' => PengajuanIzin::STATUS_DIAJUKAN,
            'catatan_validasi' => null,
            'validated_by' => null,
            'validated_at' => null,
        ];
    }
}
