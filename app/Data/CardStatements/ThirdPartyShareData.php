<?php

namespace App\Data\CardStatements;

use Spatie\LaravelData\Data;

/**
 * What one person put on an invoice and pays back ("reembolsado por").
 */
class ThirdPartyShareData extends Data
{
    public function __construct(
        public string $personName,
        public int $totalCents,
        public int $transactionsCount,
    ) {}
}
