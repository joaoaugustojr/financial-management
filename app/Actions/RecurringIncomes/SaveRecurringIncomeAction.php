<?php

namespace App\Actions\RecurringIncomes;

use App\Data\RecurringIncomes\SaveRecurringIncomeData;
use App\Models\RecurringIncome;

class SaveRecurringIncomeAction
{
    public function handle(SaveRecurringIncomeData $data, ?RecurringIncome $income = null): RecurringIncome
    {
        $income ??= new RecurringIncome;
        $income->fill([
            'name' => $data->name,
            'expected_cents' => $data->expectedCents,
            'day_of_month' => $data->dayOfMonth,
            'starts_month' => $data->startsMonth,
            'ends_month' => $data->endsMonth,
        ])->save();

        return $income;
    }
}
