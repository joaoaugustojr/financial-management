<?php

namespace App\Data\CardStatements;

use App\Data\Casts\MoneyCast;
use App\Rules\MoneyAmount;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

/**
 * What the bank offered to pay an invoice in installments: a down payment now and N parcels.
 */
class SplitCardStatementData extends Data
{
    public function __construct(
        #[MapInputName('down_payment'), WithCast(MoneyCast::class)]
        public int $downPaymentCents,
        #[MapInputName('installments_count')]
        public int $installmentsCount,
        #[MapInputName('installment'), WithCast(MoneyCast::class)]
        public int $installmentCents,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'down_payment' => ['required', new MoneyAmount],
            'installments_count' => ['required', 'integer', 'between:1,60'],
            'installment' => ['required', new MoneyAmount(positive: true)],
        ];
    }
}
