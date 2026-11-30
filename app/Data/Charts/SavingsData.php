<?php

namespace App\Data\Charts;

use Spatie\LaravelData\Data;

/**
 * Where to save: the selected month against the average of the months before it.
 */
class SavingsData extends Data
{
    /**
     * @param  list<SavingData>  $items  biggest excess first
     */
    public function __construct(
        public int $historyMonthsCount,
        public array $items,
    ) {}
}
