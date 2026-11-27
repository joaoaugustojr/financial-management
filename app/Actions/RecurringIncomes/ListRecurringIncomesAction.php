<?php

namespace App\Actions\RecurringIncomes;

use App\Models\RecurringIncome;
use Illuminate\Database\Eloquent\Collection;

class ListRecurringIncomesAction
{
    /**
     * @return Collection<int, RecurringIncome>
     */
    public function handle(): Collection
    {
        return RecurringIncome::query()->orderByDesc('is_active')->orderBy('day_of_month')->orderBy('name')->get();
    }
}
