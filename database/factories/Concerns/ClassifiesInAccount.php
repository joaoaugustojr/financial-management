<?php

namespace Database\Factories\Concerns;

use App\Models\Category;
use App\Models\PaymentSource;
use App\Models\Subcategory;

/**
 * Factory attributes for models using HasClassification: a subcategory and a payment
 * source created in the same account as the row.
 */
trait ClassifiesInAccount
{
    /**
     * @return array<string, callable>
     */
    protected function classificationDefinition(): array
    {
        return [
            'subcategory_id' => fn (array $attributes) => Subcategory::factory()->create([
                'category_id' => Category::factory()->create(['account_id' => $attributes['account_id']])->id,
            ])->id,
            'payment_source_id' => fn (array $attributes) => PaymentSource::factory()->create(['account_id' => $attributes['account_id']])->id,
        ];
    }
}
