<?php

namespace App\Support\Receivables;

use Carbon\CarbonImmutable;

/**
 * Something one person owes me: a month of card charges, one installment or a loan.
 * A refund can leave a card month negative: that is credit, not a debt.
 */
final readonly class Debt
{
    public function __construct(
        public int $amountCents,
        public ?CarbonImmutable $dueOn = null,
    ) {}
}
