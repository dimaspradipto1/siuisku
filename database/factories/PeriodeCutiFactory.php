<?php

namespace Database\Factories;

use App\Models\PeriodeCuti;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeriodeCuti>
 */
class PeriodeCutiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalMulai = fake()->dateTimeBetween('-1 year', '+1 year');
        $tanggalSelesai = (clone $tanggalMulai)->modify('+3 months');

        return [
            'kode' => fake()->unique()->bothify('CT##'),
            'nama' => 'Cuti Tahunan '.$tanggalMulai->format('Y'),
            'tanggal_mulai' => $tanggalMulai->format('Y-m-d'),
            'tanggal_selesai' => $tanggalSelesai->format('Y-m-d'),
        ];
    }
}
