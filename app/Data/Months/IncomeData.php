<?php

namespace App\Data\Months;

use App\Models\Income;
use Spatie\LaravelData\Data;

class IncomeData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public int $expectedCents,
        public ?int $receivedCents,
        public int $amountCents,
        public ?string $expectedOn,
        public ?string $receivedOn,
        public bool $isRecurring,
    ) {}

    public static function fromModel(Income $income): self
    {
        return new self(
            id: $income->id,
            name: $income->name,
            expectedCents: $income->expected_cents,
            receivedCents: $income->received_cents,
            amountCents: $income->amountCents(),
            expectedOn: $income->expected_on?->toDateString(),
            receivedOn: $income->received_on?->toDateString(),
            isRecurring: $income->recurring_income_id !== null,
        );
    }
}
