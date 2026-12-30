<?php

namespace Database\Factories;

use App\Models\Proyek;
use App\Models\ProyekProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProyekProgress>
 */
class ProyekProgressFactory extends Factory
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
            'user_id' => User::factory()->state(['role' => 'mandor']),
            'pengerjaan_persen' => 25,
            'photos' => [],
        ];
    }
}
