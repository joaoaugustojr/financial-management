<?php

namespace App\Data\PaymentSources;

use App\Enums\PaymentKind;
use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SavePaymentSourceData extends Data
{
    public function __construct(
        public string $name,
        public PaymentKind $kind,
        public ?int $closingDay = null,
        public ?int $dueDay = null,
        public bool $importsStatements = false,
    ) {}

    /**
     * Only a credit card has invoice days and an imported invoice; anything sent for other kinds is dropped.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (($properties['kind'] ?? null) !== PaymentKind::CreditCard->value) {
            $properties['closing_day'] = null;
            $properties['due_day'] = null;
            $properties['imports_statements'] = false;
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $card = PaymentKind::CreditCard->value;

        return [
            'name' => TenantRule::uniqueName('payment_sources', 'paymentSource'),
            'closing_day' => ["required_if:kind,{$card}", 'nullable', 'integer', 'between:1,31'],
            'due_day' => ["required_if:kind,{$card}", 'nullable', 'integer', 'between:1,31'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name.unique' => 'Já existe uma forma de pagamento com esse nome.',
            'closing_day.required_if' => 'Informe o dia em que a fatura fecha.',
            'due_day.required_if' => 'Informe o dia em que a fatura vence.',
        ];
    }
}
