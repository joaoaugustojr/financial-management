<?php

namespace App\Actions\InstallmentPlans;

use App\Models\InstallmentPlan;
use Illuminate\Database\Eloquent\Collection;

class ListInstallmentPlansAction
{
    /**
     * @return Collection<int, InstallmentPlan>
     */
    public function handle(): Collection
    {
        return InstallmentPlan::query()
            ->with(['subcategory.category', 'person', 'paymentSource'])
            ->orderBy('first_month')
            ->orderBy('name')
            ->get();
    }
}
