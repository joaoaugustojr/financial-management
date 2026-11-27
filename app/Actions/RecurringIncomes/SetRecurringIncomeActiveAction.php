<?php

namespace App\Actions\RecurringIncomes;

use App\Models\RecurringIncome;

class SetRecurringIncomeActiveAction
{
    public function handle(RecurringIncome $income, bool $active): RecurringIncome
    {
        $income->update(['is_active' => $active]);

        return $income;
    }
}
