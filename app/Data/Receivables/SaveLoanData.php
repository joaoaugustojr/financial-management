<?php

namespace App\Data\Receivables;

use App\Data\Casts\MoneyCast;
use App\Rules\MoneyAmount;
use App\Support\Tenancy\TenantRule;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SaveLoanData extends Data
{
    public function __construct(
        #[MapInputName('debtor_id')]
        public int $personId,
        public string $description,
        #[MapInputName('amount'), WithCast(MoneyCast::class)]
        public int $amountCents,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public CarbonImmutable $lentOn,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public ?CarbonImmutable $dueOn,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'debtor_id' => ['required', 'integer', TenantRule::exists('people')],
            'description' => ['required', 'string', 'max:80'],
            'amount' => ['required', new MoneyAmount(positive: true)],
            'lent_on' => ['required', 'date_format:Y-m-d'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:lent_on'],
        ];
    }
}
