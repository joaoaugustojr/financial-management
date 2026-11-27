<?php

namespace App\Support\Tenancy;

use Illuminate\Support\Facades\Auth;

/**
 * The account every tenant-scoped query runs against. Requests resolve it from
 * the signed-in user; console code (seeders, commands, jobs) must set it.
 */
class CurrentAccount
{
    private ?int $id = null;

    public function set(?int $accountId): void
    {
        $this->id = $accountId;
    }

    public function id(): ?int
    {
        return $this->id ?? Auth::user()?->account_id;
    }
}
