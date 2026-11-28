<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Income;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Income>
 */
class IncomeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'payment_month' => '2027-01-01',
            'name' => 'Empresa '.fake()->randomLetter(),
            'expected_cents' => 1200000,
            'expected_on' => '2027-01-05',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (Income $income) => PaymentMonthFactory::ensureOpened($income->account_id, $income->payment_month->toDateString()));
    }
}
