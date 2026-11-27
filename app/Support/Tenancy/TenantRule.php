<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Validation rules that hit the database, always scoped to the current account.
 * An unscoped `exists` would let one tenant reference another tenant's row.
 */
final class TenantRule
{
    public static function exists(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('account_id', app(CurrentAccount::class)->id());
    }

    /**
     * Full rule list for a record name that is unique in the account. A Data
     * `rules()` entry replaces the inferred rules, so length lives here too. The
     * row being edited is the route-bound model named `$routeParameter`; `$within`
     * narrows uniqueness further (e.g. to one parent).
     *
     * @param  array<string, mixed>  $within
     * @return list<mixed>
     */
    public static function uniqueName(string $table, string $routeParameter, array $within = [], int $max = 60): array
    {
        $current = request()->route($routeParameter);

        $unique = Rule::unique($table, 'name')
            ->where('account_id', app(CurrentAccount::class)->id())
            ->ignore($current instanceof Model ? $current->getKey() : null);

        foreach ($within as $column => $value) {
            $unique->where($column, $value);
        }

        return ['bail', 'required', 'string', "max:{$max}", $unique];
    }
}
