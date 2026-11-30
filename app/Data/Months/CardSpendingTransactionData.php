<?php

namespace App\Data\Months;

use App\Models\CardTransaction;
use App\Support\CardStatements\NubankStatementParser;
use Spatie\LaravelData\Data;

class CardSpendingTransactionData extends Data
{
    public function __construct(
        public int $id,
        public string $postedOn,
        public string $description,
        public int $amountCents,
        public ?string $installment,
    ) {}

    public static function fromModel(CardTransaction $transaction): self
    {
        return new self(
            id: $transaction->id,
            postedOn: $transaction->posted_on->toDateString(),
            description: trim((string) preg_replace(NubankStatementParser::INSTALLMENT_PATTERN, '', $transaction->description)),
            amountCents: $transaction->amount_cents,
            installment: $transaction->installment_number === null ? null : "{$transaction->installment_number}/{$transaction->installments_count}",
        );
    }
}
