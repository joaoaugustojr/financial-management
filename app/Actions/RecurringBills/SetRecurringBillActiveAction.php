<?php

namespace App\Actions\RecurringBills;

use App\Models\RecurringBill;

class SetRecurringBillActiveAction
{
    public function handle(RecurringBill $bill, bool $active): RecurringBill
    {
        $bill->update(['is_active' => $active]);

        return $bill;
    }
}
