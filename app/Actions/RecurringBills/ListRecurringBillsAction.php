<?php

namespace App\Actions\RecurringBills;

use App\Models\RecurringBill;
use Illuminate\Database\Eloquent\Collection;

class ListRecurringBillsAction
{
    /**
     * @return Collection<int, RecurringBill>
     */
    public function handle(): Collection
    {
        return RecurringBill::query()
            ->with(['subcategory.category', 'person', 'paymentSource'])
            ->orderByDesc('is_active')
            ->orderBy('due_day')
            ->orderBy('name')
            ->get();
    }
}
