<?php

namespace App\Data\InstallmentPlans;

use App\Data\Casts\MonthCast;
use App\Data\Casts\MoneyCast;
use App\Support\Money\Money;
use App\Support\Tenancy\TenantRule;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

/**
 * A manual plan (financing, boleto, carnê). Card plans come from the statement import.
 */
class SaveInstallmentPlanData extends Data
{
    public function __construct(
        public string $name,
        #[MapInputName('subcategory_id')]
        public int $subcategoryId,
        #[MapInputName('person_id')]
        public ?int $personId,
        #[MapInputName('payment_source_id')]
        public int $paymentSourceId,
        #[MapInputName('installment'), WithCast(MoneyCast::class)]
        public int $installmentCents,
        #[MapInputName('installments_count')]
        public int $installmentsCount,
        #[MapInputName('first_month'), WithCast(MonthCast::class)]
        public CarbonImmutable $firstMonth,
        #[MapInputName('due_day')]
        public int $dueDay,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'subcategory_id' => ['required', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['nullable', 'integer', TenantRule::exists('people')],
            'payment_source_id' => ['required', 'integer', TenantRule::exists('payment_sources')],
            'installment' => ['required', 'string', 'regex:'.Money::PATTERN, 'not_regex:/^0+(,0{1,2})?$/'],
            'installments_count' => ['required', 'integer', 'between:1,600'],
            'first_month' => ['required', 'date_format:Y-m'],
            'due_day' => ['required', 'integer', 'between:1,31'],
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
            'installment' => 'valor da parcela',
            'installments_count' => 'número de parcelas',
            'first_month' => 'primeira parcela',
            'due_day' => 'dia de vencimento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'installment.regex' => 'Use o formato 1.234,56.',
            'installment.not_regex' => 'A parcela precisa ser maior que zero.',
        ];
    }
}
