<?php

namespace App\Actions\CardStatements;

use App\Models\CardStatement;
use App\Models\InstallmentPlan;
use Illuminate\Support\Facades\DB;

class UndoCardStatementSplitAction
{
    /**
     * The invoice is due in full again; its invoice-split plan goes away, and parcels already
     * imported from later invoices stay as plain transactions.
     */
    public function handle(CardStatement $statement): void
    {
        DB::transaction(function () use ($statement): void {
            $planId = $statement->split_plan_id;

            $statement->update(['down_payment_cents' => null, 'split_plan_id' => null]);
            InstallmentPlan::whereKey($planId)->delete();
        });
    }
}
