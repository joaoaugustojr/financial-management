<?php

namespace App\Data\CardStatements;

use Spatie\LaravelData\Data;

/**
 * What one import did: new rows, and rows skipped because they were already on the invoice.
 */
class ImportResultData extends Data
{
    public function __construct(
        public int $imported,
        public int $duplicates,
    ) {}
}
