<?php

namespace App\Actions\RecurringIncomes;

use App\Models\RecurringIncome;

class DeleteRecurringIncomeAction
{
    public function handle(RecurringIncome $income): void
    {
        $income->delete();
    }
}
