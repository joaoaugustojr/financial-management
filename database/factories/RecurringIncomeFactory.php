<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\RecurringIncome;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringIncome>
 */
class RecurringIncomeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => 'Empresa '.fake()->randomLetter(),
            'expected_cents' => 1200000,
            'day_of_month' => 5,
            'starts_month' => '2027-01-01',
            'is_active' => true,
        ];
    }
}
