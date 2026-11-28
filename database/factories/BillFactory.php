<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Bill;
use App\Models\Category;
use App\Models\PaymentSource;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'payment_month' => '2027-01-01',
            'name' => fake()->words(2, true),
            'subcategory_id' => fn (array $attributes) => Subcategory::factory()->create([
                'category_id' => Category::factory()->create(['account_id' => $attributes['account_id']])->id,
            ])->id,
            'payment_source_id' => fn (array $attributes) => PaymentSource::factory()->create(['account_id' => $attributes['account_id']])->id,
            'expected_cents' => fake()->numberBetween(1000, 50000),
            'due_date' => '2027-01-10',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (Bill $bill) => PaymentMonthFactory::ensureOpened($bill->account_id, $bill->payment_month->toDateString()));
    }

    public function paid(?int $cents = null, string $on = '2027-01-08'): static
    {
        return $this->state(fn (array $attributes) => ['paid_cents' => $cents ?? $attributes['expected_cents'], 'paid_on' => $on]);
    }
}
