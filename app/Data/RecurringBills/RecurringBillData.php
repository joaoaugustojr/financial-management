<?php

namespace App\Data\RecurringBills;

use App\Data\Classification\ClassificationData;
use App\Models\RecurringBill;
use Spatie\LaravelData\Data;

class RecurringBillData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ClassificationData $classification,
        public ?int $reimbursedById,
        public int $expectedCents,
        public int $dueDay,
        public string $startsMonth,
        public ?string $endsMonth,
        public bool $isActive,
    ) {}

    public static function fromModel(RecurringBill $bill): self
    {
        return new self(
            id: $bill->id,
            name: $bill->name,
            classification: ClassificationData::fromModel($bill),
            reimbursedById: $bill->reimbursed_by_id,
            expectedCents: $bill->expected_cents,
            dueDay: $bill->due_day,
            startsMonth: $bill->starts_month->toDateString(),
            endsMonth: $bill->ends_month?->toDateString(),
            isActive: $bill->is_active,
        );
    }
}
