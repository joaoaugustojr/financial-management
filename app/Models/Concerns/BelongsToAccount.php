<?php

namespace App\Models\Concerns;

use App\Models\Account;
use App\Support\Tenancy\CurrentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Tenant isolation for domain models. Without a current account the scope
 * matches nothing, so a missing context fails closed instead of leaking rows.
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope('account', function (Builder $query): void {
            $accountId = app(CurrentAccount::class)->id();

            $accountId === null
                ? $query->whereRaw('1 = 0')
                : $query->where($query->qualifyColumn('account_id'), $accountId);
        });

        static::creating(function (self $model): void {
            if ($model->getAttribute('account_id') !== null) {
                return;
            }

            $model->setAttribute('account_id', app(CurrentAccount::class)->id()
                ?? throw new LogicException('Cannot create '.static::class.' without a current account.'));
        });
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
