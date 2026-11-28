<?php

namespace App\Data\Bills;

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
 * Marks a bill as paid (amount and date), or back to unpaid when both are empty.
 */
#[MapName(SnakeCaseMapper::class)]
class PayBillData extends Data
{
    public function __construct(
        #[MapInputName('paid'), WithCast(MoneyCast::class)]
        public ?int $paidCents,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $paidOn,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'paid' => ['present', 'nullable', 'required_with:paid_on', new MoneyAmount],
            'paid_on' => ['present', 'nullable', 'required_with:paid', 'date_format:Y-m-d'],
        ];
    }
}
