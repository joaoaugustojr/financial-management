<?php

namespace Database\Factories;

use App\Enums\CategoryIcon;
use App\Models\Account;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => fake()->unique()->words(2, true),
            'icon' => fake()->randomElement(CategoryIcon::cases()),
            'position' => 0,
        ];
    }
}
