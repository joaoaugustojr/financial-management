<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * One line of the spending curve by category: a category, "Sem categoria" or "Outras".
 */
class SpendingSeriesData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
    ) {}
}
