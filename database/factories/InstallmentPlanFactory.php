<?php

namespace Database\Factories;

use App\Enums\InstallmentOrigin;
use App\Models\Account;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Models\PaymentSource;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstallmentPlan>
 */
class InstallmentPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'origin' => InstallmentOrigin::Manual,
            'name' => fake()->words(2, true),
            'subcategory_id' => fn (array $attributes) => Subcategory::factory()->create([
                'category_id' => Category::factory()->create(['account_id' => $attributes['account_id']])->id,
            ])->id,
            'payment_source_id' => fn (array $attributes) => PaymentSource::factory()->create(['account_id' => $attributes['account_id']])->id,
            'installment_cents' => 95000,
            'installments_count' => 48,
            'first_month' => '2026-11-01',
            'due_day' => 12,
        ];
    }
}
