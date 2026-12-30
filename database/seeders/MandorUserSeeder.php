<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class MandorUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(['username' => 'mandor'], [
            'name' => 'Mandor',
            'email' => 'mandor@example.test',
            'password' => '123',
            'role' => 'mandor',
        ]);
    }
}
