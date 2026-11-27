<?php

namespace Database\Seeders;

use App\Actions\Accounts\CreateAccountAction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(CreateAccountAction $createAccount): void
    {
        $initialUser = config('app.initial_user');

        if (blank($initialUser['email']) || blank($initialUser['password'])) {
            $this->command?->warn('INITIAL_USER_EMAIL / INITIAL_USER_PASSWORD not set: no user created.');

            return;
        }

        if (User::where('email', strtolower($initialUser['email']))->exists()) {
            return;
        }

        $createAccount->handle($initialUser['name'] ?: 'Owner', $initialUser['email'], $initialUser['password']);
    }
}
