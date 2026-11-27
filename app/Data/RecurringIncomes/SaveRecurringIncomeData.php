<?php

namespace App\Data\RecurringIncomes;

use App\Data\Casts\MonthCast;
use App\Data\Casts\MoneyCast;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class SaveRecurringIncomeData extends Data
{
    public function __construct(
        public string $name,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        #[MapInputName('day_of_month')]
        public int $dayOfMonth,
        #[MapInputName('starts_month'), WithCast(MonthCast::class)]
        public CarbonImmutable $startsMonth,
        #[MapInputName('ends_month'), WithCast(MonthCast::class)]
        public ?CarbonImmutable $endsMonth,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'expected' => ['required', 'string', 'regex:'.Money::PATTERN, 'not_regex:/^0+(,0{1,2})?$/'],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
            'starts_month' => ['required', 'date_format:Y-m'],
            'ends_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:starts_month'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => 'descrição',
            'expected' => 'valor previsto',
            'day_of_month' => 'dia',
            'starts_month' => 'início',
            'ends_month' => 'fim',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'expected.regex' => 'Use o formato 1.234,56.',
            'expected.not_regex' => 'O valor precisa ser maior que zero.',
            'ends_month.after_or_equal' => 'O fim não pode ser antes do início.',
        ];
    }
}
