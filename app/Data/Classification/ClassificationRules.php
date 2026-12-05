<?php

namespace App\Data\Classification;

use App\Support\Tenancy\TenantRule;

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
     * "Reembolsado por" on a registry row, on any payment source: the row never becomes
     * a bill of mine and only reaches "A receber".
     *
     * @return array<string, list<mixed>>
     */
    public static function reimbursedBy(): array
    {
        return [
            'reimbursed_by_id' => ['nullable', 'integer', TenantRule::exists('people')],
        ];
    }
}
