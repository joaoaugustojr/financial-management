<?php

namespace App\Data\Classification;

use App\Enums\PaymentKind;
use App\Models\PaymentSource;
use App\Support\Tenancy\TenantRule;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Support\Validation\ValidationContext;

final class ClassificationRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'subcategory_id' => ['required', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['nullable', 'integer', TenantRule::exists('people')],
            'payment_source_id' => ['required', 'integer', TenantRule::exists('payment_sources')],
        ];
    }

    /**
     * "Reembolsado por" on a registry row, allowed only on a credit card: anything else
     * becomes a bill of mine when the month opens.
     *
     * @return array<string, list<mixed>>
     */
    public static function reimbursedBy(ValidationContext $context): array
    {
        $isOnCard = fn () => PaymentSource::whereKey($context->payload['payment_source_id'] ?? null)
            ->where('kind', PaymentKind::CreditCard)
            ->exists();

        return [
            'reimbursed_by_id' => ['nullable', 'integer', TenantRule::exists('people'), Rule::prohibitedIf(fn () => ! $isOnCard())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'reimbursed_by_id.prohibited' => 'Só o que é pago no cartão de crédito pode ser reembolsado.',
        ];
    }
}
