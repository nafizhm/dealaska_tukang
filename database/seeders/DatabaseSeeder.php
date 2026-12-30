<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (! $email || ! $password) {
            throw new \RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env sebelum menjalankan seeder.');
        }

        User::firstOrCreate(['email' => $email], [
            'name' => 'Administrator',
            'username' => config('admin.username', 'master'),
            'password' => $password,
            'role' => 'admin',
        ]);

        $this->call(MandorUserSeeder::class);
    }
}
