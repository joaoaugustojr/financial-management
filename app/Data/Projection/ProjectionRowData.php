<?php

namespace App\Data\Projection;

use Spatie\LaravelData\Data;

/**
 * An income, or a subcategory and "para quem", over the projected months.
 */
class ProjectionRowData extends Data
{
    /**
     * @param  list<ProjectionCellData>  $cells  one per projected month, zero when nothing falls in it
     */
    public function __construct(
        public string $key,
        public string $name,
        public ?string $personName,
        public array $cells,
    ) {}
}
