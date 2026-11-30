<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\CardStatement;
use App\Models\PaymentSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardStatement>
 */
class CardStatementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'payment_month' => '2027-01-01',
            'payment_source_id' => fn (array $attributes) => PaymentSource::factory()->creditCard()->create(['account_id' => $attributes['account_id']])->id,
            'due_date' => '2027-01-10',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (CardStatement $statement) => PaymentMonthFactory::ensureOpened($statement->account_id, $statement->payment_month->toDateString()));
    }

    public function paid(int $cents, string $on = '2027-01-10'): static
    {
        return $this->state(['paid_cents' => $cents, 'paid_on' => $on]);
    }
}
