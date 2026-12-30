<?php

namespace Database\Factories;

use App\Models\Tukang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tukang>
 */
class TukangFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '081234567890',
            'address' => fake()->address(),
            'status' => 'aktif',
        ];
    }
}
