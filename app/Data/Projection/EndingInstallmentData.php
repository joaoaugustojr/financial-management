<?php

namespace App\Data\Projection;

use Spatie\LaravelData\Data;

/**
 * A plan whose last parcel falls before the end of the projection, freeing its amount.
 */
class EndingInstallmentData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $lastMonth,
        public string $installment,
        public int $cents,
    ) {}
}
