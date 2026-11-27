<?php

namespace App\Actions\InstallmentPlans;

use App\Data\InstallmentPlans\SaveInstallmentPlanData;
use App\Models\InstallmentPlan;

class SaveInstallmentPlanAction
{
    public function handle(SaveInstallmentPlanData $data, ?InstallmentPlan $plan = null): InstallmentPlan
    {
        $plan ??= new InstallmentPlan;
        $plan->fill([
            'name' => $data->name,
            'subcategory_id' => $data->subcategoryId,
            'person_id' => $data->personId,
            'payment_source_id' => $data->paymentSourceId,
            'installment_cents' => $data->installmentCents,
            'installments_count' => $data->installmentsCount,
            'first_month' => $data->firstMonth,
            'due_day' => $data->dueDay,
        ])->save();

        return $plan;
    }
}
