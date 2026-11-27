<?php

namespace App\Http\Controllers;

use App\Actions\InstallmentPlans\DeleteInstallmentPlanAction;
use App\Actions\InstallmentPlans\ListInstallmentPlansAction;
use App\Actions\InstallmentPlans\SaveInstallmentPlanAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\InstallmentPlans\InstallmentPlanData;
use App\Data\InstallmentPlans\SaveInstallmentPlanData;
use App\Enums\InstallmentOrigin;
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

    public function store(SaveInstallmentPlanData $data, SaveInstallmentPlanAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(InstallmentPlan $installmentPlan, SaveInstallmentPlanData $data, SaveInstallmentPlanAction $action): RedirectResponse
    {
        abort_unless($installmentPlan->origin === InstallmentOrigin::Manual, 404);

        $action->handle($data, $installmentPlan);

        return back();
    }

    public function destroy(InstallmentPlan $installmentPlan, DeleteInstallmentPlanAction $action): RedirectResponse
    {
        abort_unless($installmentPlan->origin === InstallmentOrigin::Manual, 404);

        $action->handle($installmentPlan);

        return back();
    }
}
