<?php

namespace Database\Factories;

use App\Enums\InstallmentOrigin;
use App\Models\Account;
use App\Models\InstallmentPlan;
use Database\Factories\Concerns\ClassifiesInAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstallmentPlan>
 */
class InstallmentPlanFactory extends Factory
{
    use ClassifiesInAccount;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'origin' => InstallmentOrigin::Manual,
            'name' => fake()->words(2, true),
            ...$this->classificationDefinition(),
            'installment_cents' => 95000,
            'installments_count' => 48,
            'first_month' => '2026-11-01',
            'due_day' => 12,
        ];
    }

    /**
     * A plan detected on a card invoice: matched by its description key, no due day of its own.
     */
    public function card(?string $descriptionKey = null): static
    {
        return $this->state(fn (array $attributes) => [
            'origin' => InstallmentOrigin::Card,
            'description_key' => $descriptionKey ?? mb_strtolower($attributes['name']),
            'due_day' => null,
        ]);
    }
}
