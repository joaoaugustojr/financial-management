<?php

namespace App\Data\RecurringBills;

use App\Models\RecurringBill;
use Spatie\LaravelData\Data;

class RecurringBillData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public int $subcategoryId,
        public string $subcategoryName,
        public string $categoryName,
        public string $categoryIcon,
        public ?int $personId,
        public ?string $personName,
        public int $paymentSourceId,
        public string $paymentSourceName,
        public string $paymentKind,
        public int $expectedCents,
        public int $dueDay,
        public string $startsMonth,
        public ?string $endsMonth,
        public bool $isActive,
    ) {}

    public static function fromModel(RecurringBill $bill): self
    {
        $subcategory = $bill->subcategory;

        return new self(
            id: $bill->id,
            name: $bill->name,
            subcategoryId: $bill->subcategory_id,
            subcategoryName: $subcategory->name,
            categoryName: $subcategory->category->name,
            categoryIcon: $subcategory->category->icon->value,
            personId: $bill->person_id,
            personName: $bill->person?->name,
            paymentSourceId: $bill->payment_source_id,
            paymentSourceName: $bill->paymentSource->name,
            paymentKind: $bill->paymentSource->kind->value,
            expectedCents: $bill->expected_cents,
            dueDay: $bill->due_day,
            startsMonth: $bill->starts_month->toDateString(),
            endsMonth: $bill->ends_month?->toDateString(),
            isActive: $bill->is_active,
        );
    }
}
