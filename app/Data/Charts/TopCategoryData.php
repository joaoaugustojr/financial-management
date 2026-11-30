<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * The category that cost the most in the selected month.
 */
class TopCategoryData extends Data
{
    public function __construct(
        public string $name,
        public int $cents,
    ) {}
}
