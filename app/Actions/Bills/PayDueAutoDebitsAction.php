<?php

namespace App\Actions\Bills;

use App\Enums\PaymentKind;
use App\Models\Bill;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PayDueAutoDebitsAction
{
    /**
     * Marks the current account's auto-debit bills due up to today as paid on their due date.
     * Days the machine was off are caught up; a bill is handled once, so an undo sticks.
     *
     * @return int how many bills were marked paid
     */
    public function handle(CarbonImmutable $today): int
    {
        return Bill::query()
            ->whereNull('paid_on')
            ->whereNull('auto_debited_at')
            ->where('due_date', '<=', $today)
            ->whereHas('paymentSource', fn (Builder $query) => $query->where('kind', PaymentKind::AutoDebit))
            ->update([
                'paid_cents' => DB::raw('expected_cents'),
                'paid_on' => DB::raw('due_date'),
                'auto_debited_at' => now(),
            ]);
    }
}
