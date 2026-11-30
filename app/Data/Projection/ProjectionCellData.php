<?php

namespace App\Data\Projection;

use Spatie\LaravelData\Data;

/**
 * One row in one month: certain amounts, plus the card average when it is estimated.
 */
class ProjectionCellData extends Data
{
    public function __construct(
        public int $cents,
        public bool $isEstimated,
        public ?string $installment,
    ) {}
}
