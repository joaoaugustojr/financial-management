<?php

namespace App\Data\Months;

use App\Data\Casts\MoneyCast;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * Marks a bill paid or an income received (amount and date), or undoes it when both are empty.
 */
class SettleData extends Data
{
    public function __construct(
        #[MapInputName('amount'), WithCast(MoneyCast::class)]
        public ?int $amountCents,
        #[MapInputName('date'), WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $on,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'amount' => ['present', 'nullable', 'required_with:date', new MoneyAmount],
            'date' => ['present', 'nullable', 'required_with:amount', 'date_format:Y-m-d'],
        ];
    }
}
