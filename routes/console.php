<?php

use App\Actions\Bills\PayDueAutoDebitsAction;
use App\Models\Account;
use App\Support\Tenancy\CurrentAccount;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bills:pay-auto-debits', function (CurrentAccount $currentAccount, PayDueAutoDebitsAction $action) {
    $today = CarbonImmutable::today();
    $paid = 0;

    Account::query()->each(function (Account $account) use ($currentAccount, $action, $today, &$paid): void {
        $paid += $currentAccount->runAs($account->id, fn () => $action->handle($today));
    });

    $this->info("{$paid} auto-debit bill(s) marked as paid.");
})->purpose('Mark due auto-debit bills as paid, running account by account');

// Hourly, because the scheduler never replays missed runs and the machine may be off at any fixed time.
Schedule::command('bills:pay-auto-debits')->hourly();
