<?php

namespace Database\Factories;

use App\Models\JenisPekerjaan;
use App\Models\Proyek;
use App\Models\Tukang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proyek>
 */
class ProyekFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tgl_mulai' => now()->toDateString(),
            'jenis_pekerjaan_id' => JenisPekerjaan::factory(),
            'tukang_id' => Tukang::factory(),
            'nilai_proyek' => 150000,
            'pembayaran_persen' => 0,
            'retensi_persen' => 5,
            'pengerjaan_persen' => 0,
        ];
    }
}
