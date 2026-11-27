<?php

namespace App\Data\RecurringIncomes;

use App\Models\RecurringIncome;
use Spatie\LaravelData\Data;

class RecurringIncomeData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public int $expectedCents,
        public int $dayOfMonth,
        public string $startsMonth,
        public ?string $endsMonth,
        public bool $isActive,
    ) {}

    public static function fromModel(RecurringIncome $income): self
    {
        return new self(
            id: $income->id,
            name: $income->name,
            expectedCents: $income->expected_cents,
            dayOfMonth: $income->day_of_month,
            startsMonth: $income->starts_month->toDateString(),
            endsMonth: $income->ends_month?->toDateString(),
            isActive: $income->is_active,
        );
    }
}
