<?php

namespace App\Data\Months;

use App\Enums\BillStatus;
use App\Models\CardTransaction;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * My own card spending in the month for one subcategory, card and "para quem":
 * the sum of the invoice's transactions, third parties left out. Its status is the
 * invoice's, since the invoice is what gets paid.
 */
class CardSpendingData extends Data
{
    /**
     * @param  list<CardSpendingTransactionData>  $transactions  newest first
     */
    public function __construct(
        public string $key,
        public int $paymentSourceId,
        public string $cardName,
        public ?string $subcategoryName,
        public ?string $personName,
        public int $totalCents,
        public int $transactionsCount,
        public BillStatus $status,
        public array $transactions,
    ) {}

    /**
     * Takes an aggregate row (`card_statement_id`, `subcategory_id`, `person_id`, `total_cents`,
     * `transactions_count`) with `statement.paymentSource`, `subcategory` and `person` loaded,
     * plus the transactions it sums.
     *
     * @param  list<CardSpendingTransactionData>  $transactions
     */
    public static function fromAggregate(CardTransaction $row, array $transactions, CarbonImmutable $today): self
    {
        return new self(
            key: self::keyOf($row),
            paymentSourceId: $row->statement->payment_source_id,
            cardName: $row->statement->paymentSource->name,
            subcategoryName: $row->subcategory?->name,
            personName: $row->person?->name,
            totalCents: (int) $row->getAttribute('total_cents'),
            transactionsCount: (int) $row->getAttribute('transactions_count'),
            status: $row->statement->status($today),
            transactions: $transactions,
        );
    }

    /**
     * The same key for an aggregate row and for each transaction it sums.
     */
    public static function keyOf(CardTransaction $row): string
    {
        return "{$row->card_statement_id}-{$row->subcategory_id}-{$row->person_id}";
    }
}
