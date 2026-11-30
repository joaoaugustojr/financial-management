<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\RecurringBill;
use Database\Factories\Concerns\ClassifiesInAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringBill>
 */
class RecurringBillFactory extends Factory
{
    use ClassifiesInAccount;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->words(2, true),
            ...$this->classificationDefinition(),
            'expected_cents' => fake()->numberBetween(1000, 50000),
            'due_day' => fake()->numberBetween(1, 28),
            'starts_month' => '2027-01-01',
            'is_active' => true,
        ];
    }
}
