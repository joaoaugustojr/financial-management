<?php

namespace App\Actions\RecurringBills;

use App\Models\RecurringBill;

class DeleteRecurringBillAction
{
    /**
     * Months already opened keep their own copy of the bill (snapshot), so the
     * template can go away without touching history.
     */
    public function handle(RecurringBill $bill): void
    {
        $bill->delete();
    }
}
