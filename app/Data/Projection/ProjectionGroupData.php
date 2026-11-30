<?php

namespace App\Data\Projection;

use App\Enums\CategoryIcon;
use Spatie\LaravelData\Data;

/**
 * One category block of projected expenses.
 */
class ProjectionGroupData extends Data
{
    /**
     * @param  list<ProjectionRowData>  $rows
     * @param  list<int>  $totals  one per projected month
     */
    public function __construct(
        public string $key,
        public string $name,
        public ?CategoryIcon $icon,
        public array $rows,
        public array $totals,
    ) {}
}
