<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\PaymentSource;
use App\Models\RecurringBill;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringBill>
 */
class RecurringBillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->words(2, true),
            'subcategory_id' => fn (array $attributes) => Subcategory::factory()->create([
                'category_id' => Category::factory()->create(['account_id' => $attributes['account_id']])->id,
            ])->id,
            'payment_source_id' => fn (array $attributes) => PaymentSource::factory()->create(['account_id' => $attributes['account_id']])->id,
            'expected_cents' => fake()->numberBetween(1000, 50000),
            'due_day' => fake()->numberBetween(1, 28),
            'starts_month' => '2027-01-01',
            'is_active' => true,
        ];
    }
}
