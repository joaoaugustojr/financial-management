<?php

namespace App\Data\Receivables;

use App\Models\Loan;
use Spatie\LaravelData\Data;

class LoanData extends Data
{
    public function __construct(
        public int $id,
        public int $personId,
        public string $description,
        public int $amountCents,
        public string $lentOn,
        public ?string $dueOn,
    ) {}

    public static function fromModel(Loan $loan): self
    {
        return new self(
            id: $loan->id,
            personId: $loan->person_id,
            description: $loan->description,
            amountCents: $loan->amount_cents,
            lentOn: $loan->lent_on->toDateString(),
            dueOn: $loan->due_on?->toDateString(),
        );
    }
}
