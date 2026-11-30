<?php

namespace App\Data\Months;

use App\Models\CardTransaction;
use App\Support\CardStatements\CardDescription;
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
            description: CardDescription::name($transaction->description),
            amountCents: $transaction->amount_cents,
            installment: $transaction->installmentLabel(),
        );
    }
}
