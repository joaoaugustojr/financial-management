<?php

namespace App\Support\Tenancy;

use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * The account every tenant-scoped query runs against. Requests resolve it from
 * the signed-in user; code without one (seeders, commands, jobs) uses runAs().
 */
class CurrentAccount
{
    private ?int $id = null;

    public function id(): ?int
    {
        return $this->id ?? Auth::user()?->account_id;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(int $accountId, Closure $callback): mixed
    {
        $previous = $this->id;
        $this->id = $accountId;

        try {
            return $callback();
        } finally {
            $this->id = $previous;
        }
    }
}
