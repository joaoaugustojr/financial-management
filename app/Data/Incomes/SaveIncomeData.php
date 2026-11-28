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

#[MapName(SnakeCaseMapper::class)]
class SaveIncomeData extends Data
{
    public function __construct(
        public string $name,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $expectedOn,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'expected' => ['required', new MoneyAmount(positive: true)],
            'expected_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
