<?php

namespace Database\Factories;

use App\Enums\PaymentKind;
use App\Models\Account;
use App\Models\PaymentSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentSource>
 */
class PaymentSourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->unique()->word(),
            'kind' => PaymentKind::Boleto,
        ];
    }

    public function creditCard(int $closingDay = 3, int $dueDay = 10): static
    {
        return $this->state(['kind' => PaymentKind::CreditCard, 'closing_day' => $closingDay, 'due_day' => $dueDay, 'imports_statements' => true]);
    }
}
