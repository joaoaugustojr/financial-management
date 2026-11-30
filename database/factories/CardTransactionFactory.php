<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CardTransaction>
 */
class CardTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'card_statement_id' => fn (array $attributes) => CardStatement::factory()->create(['account_id' => $attributes['account_id']])->id,
            'posted_on' => '2026-12-12',
            'description' => 'Mercado '.fake()->unique()->randomNumber(5),
            'amount_cents' => fake()->numberBetween(1000, 50000),
            'occurrence' => 1,
        ];
    }
}
