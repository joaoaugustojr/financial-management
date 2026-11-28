<?php

namespace App\Actions\Months;

use App\Models\PaymentMonth;
use Illuminate\Support\Facades\DB;

class UndoMonthOpeningAction
{
    /**
     * Removes the month with every bill and income in it, payments included, so it
     * can be opened again from the registry. Registry rows are not touched.
     */
    public function handle(PaymentMonth $month): void
    {
        DB::transaction(function () use ($month): void {
            $month->bills()->delete();
            $month->incomes()->delete();
            $month->delete();
        });
    }
}
