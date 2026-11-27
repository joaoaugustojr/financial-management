<?php

namespace App\Data\PaymentSources;

use App\Enums\PaymentKind;
use App\Models\PaymentSource;
use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

class SavePaymentSourceData extends Data
{
    public function __construct(
        public string $name,
        public PaymentKind $kind,
        #[MapInputName('closing_day')]
        public ?int $closingDay = null,
        #[MapInputName('due_day')]
        public ?int $dueDay = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $source = request()->route('paymentSource');
        $card = PaymentKind::CreditCard->value;

        return [
            'name' => ['bail', 'required', 'string', 'max:60', TenantRule::unique('payment_sources', 'name', $source instanceof PaymentSource ? $source->id : null)],
            'closing_day' => ["required_if:kind,{$card}", 'nullable', 'integer', 'between:1,31'],
            'due_day' => ["required_if:kind,{$card}", 'nullable', 'integer', 'between:1,31'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['name' => 'nome', 'kind' => 'tipo', 'closing_day' => 'dia de fechamento', 'due_day' => 'dia de vencimento'];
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
