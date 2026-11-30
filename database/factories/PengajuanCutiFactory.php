<?php

namespace Database\Factories;

use App\Models\PengajuanCuti;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengajuanCuti>
 */
class PengajuanCutiFactory extends Factory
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
            'periode_cuti_id' => null,
            'jenis_cuti_id' => null,
            'tanggal_mulai' => now()->startOfWeek()->toDateString(),
            'tanggal_selesai' => now()->startOfWeek()->toDateString(),
            'lama_cuti' => 1,
            'keperluan' => fake()->sentence(),
            'status' => PengajuanCuti::STATUS_DIAJUKAN,
            'catatan_validasi' => null,
            'validated_by' => null,
            'validated_at' => null,
        ];
    }
}
