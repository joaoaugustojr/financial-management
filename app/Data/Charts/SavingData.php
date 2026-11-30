<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * A subcategory that cost more in the selected month than its own recent average.
 */
class SavingData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        public string $categoryName,
        public int $currentCents,
        public int $averageCents,
    ) {}
}
