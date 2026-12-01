<?php

namespace App\Data\RecurringBills;

use App\Data\Casts\MoneyCast;
use App\Data\Casts\MonthCast;
use App\Data\Classification\ClassificationRules;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Support\Validation\ValidationContext;

#[MapName(SnakeCaseMapper::class)]
class SaveRecurringBillData extends Data
{
    public function __construct(
        public string $name,
        public int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
        public int $paymentSourceId,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        public int $dueDay,
        #[WithCast(MonthCast::class)]
        public CarbonImmutable $startsMonth,
        #[WithCast(MonthCast::class)]
        public ?CarbonImmutable $endsMonth,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(ValidationContext $context): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            ...ClassificationRules::rules(),
            ...ClassificationRules::reimbursedBy($context),
            'expected' => ['required', new MoneyAmount],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'starts_month' => ['required', 'date_format:Y-m'],
            'ends_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:starts_month'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ClassificationRules::messages();
    }
}
