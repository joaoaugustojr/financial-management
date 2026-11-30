<?php

namespace App\Data\CardStatements;

use App\Enums\BillStatus;
use App\Models\CardStatement;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class CardStatementData extends Data
{
    public function __construct(
        public int $id,
        public int $paymentSourceId,
        public string $cardName,
        public int $totalCents,
        public int $transactionsCount,
        public ?int $paidCents,
        public int $amountCents,
        public string $dueDate,
        public ?string $paidOn,
        public BillStatus $status,
    ) {}

    /**
     * Query the statement with `withTotals()`.
     */
    public static function fromModel(CardStatement $statement, CarbonImmutable $today): self
    {
        $totalCents = (int) $statement->transactions_sum_amount_cents;

        return new self(
            id: $statement->id,
            paymentSourceId: $statement->payment_source_id,
            cardName: $statement->paymentSource->name,
            totalCents: $totalCents,
            transactionsCount: (int) $statement->transactions_count,
            paidCents: $statement->paid_cents,
            amountCents: $statement->paid_cents ?? $totalCents,
            dueDate: $statement->due_date->toDateString(),
            paidOn: $statement->paid_on?->toDateString(),
            status: $statement->status($today),
        );
    }
}
