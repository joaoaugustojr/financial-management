<?php

namespace App\Data\Months;

use App\Data\Casts\MoneyCast;
use App\Data\Classification\ClassificationRules;
use App\Rules\MoneyAmount;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SaveBillData extends Data
{
    public function __construct(
        public string $name,
        public int $subcategoryId,
        public ?int $personId,
        public int $paymentSourceId,
        #[MapInputName('expected'), WithCast(MoneyCast::class)]
        public int $expectedCents,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        public CarbonImmutable $dueDate,
        public ?string $boletoLine,
    ) {}

    /**
     * The boleto line is pasted with dots and spaces; only its digits are kept.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $digits = preg_replace('/\D/', '', (string) ($properties['boleto_line'] ?? ''));
        $properties['boleto_line'] = $digits === '' ? null : $digits;

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            ...ClassificationRules::rules(),
            'expected' => ['required', new MoneyAmount],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'boleto_line' => ['nullable', 'string', 'regex:/^[0-9]{47,48}$/'],
        ];
    }
}
