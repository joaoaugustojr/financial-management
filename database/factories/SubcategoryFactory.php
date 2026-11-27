<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subcategory>
 */
class SubcategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'account_id' => fn (array $attributes) => Category::withoutGlobalScopes()->whereKey($attributes['category_id'])->value('account_id'),
            'name' => fake()->unique()->words(2, true),
            'position' => 0,
        ];
    }
}
