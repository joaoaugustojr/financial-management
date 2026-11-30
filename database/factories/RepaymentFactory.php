<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Person;
use App\Models\Repayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Repayment>
 */
class RepaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'person_id' => fn (array $attributes) => Person::factory()->create(['account_id' => $attributes['account_id']])->id,
            'amount_cents' => 10000,
            'received_on' => '2027-01-15',
        ];
    }
}
