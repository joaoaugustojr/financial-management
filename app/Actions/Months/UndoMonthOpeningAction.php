<?php

namespace App\Actions\Months;

use App\Enums\InstallmentOrigin;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use Illuminate\Support\Facades\DB;

class UndoMonthOpeningAction
{
    /**
     * Removes the month with every bill, income and card statement in it (transactions and invoice splits included), payments included, so it
     * can be opened again from the registry. Registry rows are not touched.
     */
    public function handle(PaymentMonth $month): void
    {
        DB::transaction(function () use ($month): void {
            $month->bills()->delete();
            $month->incomes()->delete();
            $splitPlanIds = $month->cardStatements()->whereNotNull('split_plan_id')->pluck('split_plan_id');
            $month->cardStatements()->delete();
            InstallmentPlan::whereKey($splitPlanIds)->delete();
            // Card plans only exist through their imported parcels; reimporting recreates them.
            InstallmentPlan::where('origin', InstallmentOrigin::Card)->whereDoesntHave('cardTransactions')->delete();
            $month->delete();
        });
    }
}
