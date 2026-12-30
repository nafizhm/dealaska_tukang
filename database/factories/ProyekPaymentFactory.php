<?php

namespace Database\Factories;

use App\Models\ProyekPayment;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProyekPayment>
 */
class ProyekPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyek_id' => Proyek::factory(),
            'user_id' => User::factory(),
            'tanggal' => now()->toDateString(),
            'jenis' => 'pembayaran',
            'jumlah' => '10000.00',
            'keterangan' => null,
        ];
    }
}
