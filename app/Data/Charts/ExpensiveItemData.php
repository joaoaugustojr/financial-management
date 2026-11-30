<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * One bill or one card charge of the selected month, my own share only.
 */
class ExpensiveItemData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        public string $subcategoryName,
        public bool $isCard,
        public int $cents,
    ) {}
}
