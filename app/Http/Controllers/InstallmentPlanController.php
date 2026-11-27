<?php

namespace App\Http\Controllers;

use App\Actions\InstallmentPlans\ListInstallmentPlansAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\InstallmentPlans\InstallmentPlanData;
use App\Data\InstallmentPlans\SaveInstallmentPlanData;
use App\Models\InstallmentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InstallmentPlanController extends Controller
{
    public function index(ListInstallmentPlansAction $action, ListFormOptionsAction $options): Response
    {
        $today = CarbonImmutable::today();

        return Inertia::render('installment-plans/Index', [
            'plans' => $action->handle()->map(fn (InstallmentPlan $plan) => InstallmentPlanData::fromModel($plan, $today))->values(),
            ...$options->handle(),
        ]);
    }

    public function store(SaveInstallmentPlanData $data): RedirectResponse
    {
        InstallmentPlan::create($data->toArray());

        return back();
    }

    public function update(InstallmentPlan $manualInstallmentPlan, SaveInstallmentPlanData $data): RedirectResponse
    {
        $manualInstallmentPlan->update($data->toArray());

        return back();
    }

    public function destroy(InstallmentPlan $manualInstallmentPlan): RedirectResponse
    {
        $manualInstallmentPlan->delete();

        return back();
    }
}
