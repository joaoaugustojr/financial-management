<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * The latest month of the curve against the month before it.
 */
class SpendingComparisonData extends Data
{
    /**
     * @param  list<SpendingChangeData>  $categories  every category spent on in either month, in category order
     * @param  list<SpendingChangeData>  $risingSubcategories  the subcategories that rose the most
     */
    public function __construct(
        public string $month,
        public string $previousMonth,
        public array $categories,
        public array $risingSubcategories,
    ) {}
}
