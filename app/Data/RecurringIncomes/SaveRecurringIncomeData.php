<?php

namespace App\Data\RecurringIncomes;

use App\Data\Casts\MoneyCast;
use App\Data\Casts\MonthCast;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SaveRecurringIncomeData extends Data
{
    public function __construct(
        public string $name,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        public int $dayOfMonth,
        #[WithCast(MonthCast::class)]
        public CarbonImmutable $startsMonth,
        #[WithCast(MonthCast::class)]
        public ?CarbonImmutable $endsMonth,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'expected' => ['required', new MoneyAmount(positive: true)],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'starts_month' => ['required', 'date_format:Y-m'],
            'ends_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:starts_month'],
        ];
    }
}
