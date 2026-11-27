<?php

namespace App\Support\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules that hit the database, always scoped to the current account.
 * An unscoped `exists` would let one tenant reference another tenant's row.
 */
final class TenantRule
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('account_id', app(CurrentAccount::class)->id());
    }

    public static function unique(string $table, string $column, mixed $ignoreId = null): Unique
    {
        return Rule::unique($table, $column)
            ->where('account_id', app(CurrentAccount::class)->id())
            ->ignore($ignoreId);
    }
}
