<?php

namespace App\Actions\RecurringBills;

use App\Data\RecurringBills\SaveRecurringBillData;
use App\Models\RecurringBill;

class SaveRecurringBillAction
{
    public function handle(SaveRecurringBillData $data, ?RecurringBill $bill = null): RecurringBill
    {
        $bill ??= new RecurringBill;
        $bill->fill([
            'name' => $data->name,
            'subcategory_id' => $data->subcategoryId,
            'person_id' => $data->personId,
            'payment_source_id' => $data->paymentSourceId,
            'expected_cents' => $data->expectedCents,
            'due_day' => $data->dueDay,
            'starts_month' => $data->startsMonth,
            'ends_month' => $data->endsMonth,
            'is_active' => $data->isActive,
        ])->save();

        return $bill;
    }
}
