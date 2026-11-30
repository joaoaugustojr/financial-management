<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * What a category or a subcategory cost in the compared month and in the one before.
 */
class SpendingChangeData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        public ?string $categoryName,
        public int $currentCents,
        public int $previousCents,
    ) {}
}
