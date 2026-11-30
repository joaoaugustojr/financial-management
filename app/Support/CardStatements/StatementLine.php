<?php

namespace App\Support\CardStatements;

use Carbon\CarbonImmutable;

/**
 * One purchase, fee or refund read from a card statement file.
 */
final readonly class StatementLine
{
    public function __construct(
        public CarbonImmutable $postedOn,
        public string $description,
        public int $amountCents,
        public ?int $installmentNumber,
        public ?int $installmentsCount,
        public int $occurrence,
    ) {}
}
