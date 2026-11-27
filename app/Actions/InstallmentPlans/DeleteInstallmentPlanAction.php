<?php

namespace App\Actions\InstallmentPlans;

use App\Models\InstallmentPlan;

class DeleteInstallmentPlanAction
{
    public function handle(InstallmentPlan $plan): void
    {
        $plan->delete();
    }
}
