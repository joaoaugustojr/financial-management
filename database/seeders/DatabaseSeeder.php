<?php

namespace Database\Seeders;

use App\Actions\Categories\CreateDefaultCategoriesAction;
use App\Actions\PaymentSources\CreateDefaultPaymentSourcesAction;
use App\Models\Account;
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

        $email = strtolower($initialUser['email']);

        if (User::where('email', $email)->exists()) {
            return;
        }

        $name = $initialUser['name'] ?: 'Owner';
        $account = Account::create(['name' => $name]);

        $account->users()->forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $initialUser['password'],
            'email_verified_at' => now(),
        ]);

        app(CreateDefaultCategoriesAction::class)->handle($account);
        app(CreateDefaultPaymentSourcesAction::class)->handle($account);
    }
}
