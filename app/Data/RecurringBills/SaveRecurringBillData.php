<?php

namespace App\Data\RecurringBills;

use App\Data\Casts\MonthCast;
use App\Data\Casts\MoneyCast;
use App\Support\Money\Money;
use App\Support\Tenancy\TenantRule;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class SaveRecurringBillData extends Data
{
    public function __construct(
        public string $name,
        #[MapInputName('subcategory_id')]
        public int $subcategoryId,
        #[MapInputName('person_id')]
        public ?int $personId,
        #[MapInputName('payment_source_id')]
        public int $paymentSourceId,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        #[MapInputName('due_day')]
        public int $dueDay,
        #[MapInputName('starts_month'), WithCast(MonthCast::class)]
        public CarbonImmutable $startsMonth,
        #[MapInputName('ends_month'), WithCast(MonthCast::class)]
        public ?CarbonImmutable $endsMonth,
        #[MapInputName('is_active')]
        public bool $isActive = true,
    ) {}

    /**
     * Every rule is listed (these replace the inferred ones) so money and months
     * are checked as text before the casts run.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'subcategory_id' => ['required', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['nullable', 'integer', TenantRule::exists('people')],
            'payment_source_id' => ['required', 'integer', TenantRule::exists('payment_sources')],
            'expected' => ['required', 'string', 'regex:'.Money::PATTERN],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'starts_month' => ['required', 'date_format:Y-m'],
            'ends_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:starts_month'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => 'nome',
            'subcategory_id' => 'subcategoria',
            'person_id' => 'para quem',
            'payment_source_id' => 'forma de pagamento',
            'expected' => 'valor previsto',
            'due_day' => 'dia de vencimento',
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
            'ends_month.after_or_equal' => 'O fim não pode ser antes do início.',
        ];
    }
}
