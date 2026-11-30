<?php

namespace App\Data\Months;

use App\Data\Classification\ClassificationData;
use App\Enums\BillStatus;
use App\Models\Bill;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class BillData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ClassificationData $classification,
        public int $expectedCents,
        public ?int $paidCents,
        public int $amountCents,
        public string $dueDate,
        public ?string $paidOn,
        public ?string $boletoLine,
        public BillStatus $status,
        public ?string $installment,
        public bool $isRecurring,
    ) {}

    /**
     * Query the bill with `withClassification()` and `installmentPlan`.
     */
    public static function fromModel(Bill $bill, CarbonImmutable $today): self
    {
        $number = $bill->installmentPlan?->schedule()->numberIn($bill->payment_month);

        return new self(
            id: $bill->id,
            name: $bill->name,
            classification: ClassificationData::fromModel($bill),
            expectedCents: $bill->expected_cents,
            paidCents: $bill->paid_cents,
            amountCents: $bill->amountCents(),
            dueDate: $bill->due_date->toDateString(),
            paidOn: $bill->paid_on?->toDateString(),
            boletoLine: $bill->boleto_line,
            status: $bill->status($today),
            installment: $number === null ? null : "{$number}/{$bill->installmentPlan->installments_count}",
            isRecurring: $bill->recurring_bill_id !== null,
        );
    }
}
