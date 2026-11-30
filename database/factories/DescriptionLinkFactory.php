<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Category;
use App\Models\DescriptionLink;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DescriptionLink>
 */
class DescriptionLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'description' => 'loja '.fake()->unique()->word(),
            'subcategory_id' => fn (array $attributes) => Subcategory::factory()->create([
                'category_id' => Category::factory()->create(['account_id' => $attributes['account_id']])->id,
            ])->id,
        ];
    }
}
