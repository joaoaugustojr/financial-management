<?php

namespace App\Data\Incomes;

use App\Data\Casts\MoneyCast;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Marks an income as received (amount and date), or back to expected when both are empty.
 */
#[MapName(SnakeCaseMapper::class)]
class ReceiveIncomeData extends Data
{
    public function __construct(
        #[MapInputName('received'), WithCast(MoneyCast::class)]
        public ?int $receivedCents,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $receivedOn,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'received' => ['present', 'nullable', 'required_with:received_on', new MoneyAmount],
            'received_on' => ['present', 'nullable', 'required_with:received', 'date_format:Y-m-d'],
        ];
    }
}
