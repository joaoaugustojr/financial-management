<?php

namespace App\Data\Receivables;

use App\Enums\ReceivableStatus;
use Spatie\LaravelData\Data;

/**
 * One line of what a person owes: the charges of one invoice (named only when there is
 * one charge), one installment (imported, or expected in a future invoice) or a loan.
 */
class ReceivableItemData extends Data
{
    public function __construct(
        public string $key,
        public ?string $name,
        public ?string $installment,
        public ?string $month,
        public ?string $cardName,
        public ?int $transactionsCount,
        public ?LoanData $loan,
        public int $amountCents,
        public int $receivedCents,
        public int $openCents,
        public ReceivableStatus $status,
    ) {}
}
