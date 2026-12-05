<?php

namespace App\Data\InstallmentPlans;

use App\Data\Casts\MoneyCast;
use App\Data\Casts\MonthCast;
use App\Data\Classification\ClassificationRules;
use App\Models\InstallmentPlan;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A manual plan (financing, boleto, carnê). Card plans come from the statement import.
 */
#[MapName(SnakeCaseMapper::class)]
class SaveInstallmentPlanData extends Data
{
    public function __construct(
        public string $name,
        public int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
        public int $paymentSourceId,
        #[MapInputName('installment'), WithCast(MoneyCast::class)]
        public int $installmentCents,
        public int $installmentsCount,
        #[WithCast(MonthCast::class)]
        public CarbonImmutable $firstMonth,
        public int $dueDay,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            ...ClassificationRules::rules(),
            ...ClassificationRules::reimbursedBy(),
            'installment' => ['required', new MoneyAmount(positive: true)],
            'installments_count' => ['required', 'integer', 'between:1,'.InstallmentPlan::MAX_INSTALLMENTS],
            'first_month' => ['required', 'date_format:Y-m'],
            'due_day' => ['required', 'integer', 'between:1,31'],
        ];
    }
}
