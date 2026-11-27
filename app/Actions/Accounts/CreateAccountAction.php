<?php

namespace App\Actions\Accounts;

use App\Actions\Categories\CreateDefaultCategoriesAction;
use App\Actions\PaymentSources\CreateDefaultPaymentSourcesAction;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A new tenant with its first user and the starting registry every account gets.
 */
class CreateAccountAction
{
    public function __construct(
        private CreateDefaultCategoriesAction $defaultCategories,
        private CreateDefaultPaymentSourcesAction $defaultPaymentSources,
    ) {}

    public function handle(string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password): User {
            $account = Account::create(['name' => $name]);

            $user = $account->users()->forceCreate([
                'name' => $name,
                'email' => strtolower($email),
                'password' => $password,
                'email_verified_at' => now(),
            ]);

            $this->defaultCategories->handle($account);
            $this->defaultPaymentSources->handle($account);

            return $user;
        });
    }
}
