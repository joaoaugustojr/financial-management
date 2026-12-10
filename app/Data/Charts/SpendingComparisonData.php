<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * The selected month against the month before it.
 */
class SpendingComparisonData extends Data
{
    /**
     * @param  list<SpendingChangeData>  $categories  every category spent on in either month, in category order
     * @param  list<SpendingChangeData>  $risingSubcategories  the subcategories that rose the most
     * @param  array<string, list<SpendingChangeData>>  $subcategoriesByCategory  category key → every subcategory spent on in either month, in the order of the categories screen
     */
    public function __construct(
        public string $previousMonth,
        public array $categories,
        public array $risingSubcategories,
        public array $subcategoriesByCategory,
    ) {}
}
