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
        $initialUser = config('app.initial_user');

        if (blank($initialUser['email']) || blank($initialUser['password'])) {
            $this->command?->warn('INITIAL_USER_EMAIL / INITIAL_USER_PASSWORD not set: no user created.');

            return;
        }

        User::firstOrCreate(
            ['email' => strtolower($initialUser['email'])],
            [
                'name' => $initialUser['name'] ?: 'Owner',
                'password' => $initialUser['password'],
                'email_verified_at' => now(),
            ],
        );
    }
}
