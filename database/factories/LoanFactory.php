<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Loan;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'person_id' => fn (array $attributes) => Person::factory()->create(['account_id' => $attributes['account_id']])->id,
            'description' => 'Empréstimo',
            'amount_cents' => 100000,
            'lent_on' => '2027-01-10',
        ];
    }
}
