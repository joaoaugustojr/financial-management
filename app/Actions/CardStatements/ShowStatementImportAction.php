<?php

namespace App\Actions\CardStatements;

use App\Data\CardStatements\CardStatementData;
use App\Data\CardTransactions\TransactionGroupData;
use App\Data\PaymentSources\PaymentSourceData;
use App\Enums\PaymentKind;
use App\Models\CardStatement;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;

class ShowStatementImportAction
{
    /**
     * The import screen: opened months, active cards, and the invoice already imported for
     * the chosen pair with its transactions grouped for categorization. Without a valid
     * choice it falls back to the current (or latest opened) month and the first card.
     *
     * @return array{months: list<string>, cards: list<PaymentSourceData>, month: string|null, cardId: int|null, statement: CardStatementData|null, groups: list<TransactionGroupData>}
     */
    public function handle(?string $month, ?int $cardId, CarbonImmutable $today): array
    {
        $months = PaymentMonth::orderByDesc('payment_month')->pluck('payment_month')
            ->map(fn (CarbonImmutable $opened) => Month::format($opened));
        $cards = PaymentSource::where('kind', PaymentKind::CreditCard)->withoutArchived()->orderBy('name')->get();

        $month = $months->first(fn (string $opened) => $opened === $month)
            ?? $months->first(fn (string $opened) => $opened === Month::format($today))
            ?? $months->first();
        $card = $cards->firstWhere('id', $cardId) ?? $cards->first();

        $statement = $month === null || $card === null ? null : CardStatement::query()
            ->where('payment_month', Month::parse($month))
            ->where('payment_source_id', $card->id)
            ->withTotals()
            ->first();

        return [
            'months' => array_values($months->all()),
            'cards' => array_values($cards->map(PaymentSourceData::fromModel(...))->all()),
            'month' => $month,
            'cardId' => $card?->id,
            'statement' => $statement === null ? null : CardStatementData::fromModel($statement, $today),
            'groups' => $statement === null ? [] : TransactionGroupData::fromTransactions($statement->transactions()->get()),
        ];
    }
}
