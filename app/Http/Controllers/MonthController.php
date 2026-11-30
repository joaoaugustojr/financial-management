<?php

namespace App\Http\Controllers;

use App\Actions\Months\OpenMonthAction;
use App\Actions\Months\ShowMonthAction;
use App\Actions\Months\UndoMonthOpeningAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\Months\OpenMonthData;
use App\Models\PaymentMonth;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MonthController extends Controller
{
    public function current(): RedirectResponse
    {
        return to_route('months.show', Month::format(CarbonImmutable::today()));
    }

    public function show(string $period, ShowMonthAction $action, ListFormOptionsAction $options): Response
    {
        $month = Month::parse($period);

        return Inertia::render('months/Show', [
            'month' => $period,
            'previousMonth' => Month::format($month->subMonthNoOverflow()),
            'nextMonth' => Month::format($month->addMonthNoOverflow()),
            ...$action->handle($month, CarbonImmutable::today()),
            ...$options->handle(),
        ]);
    }

    public function store(OpenMonthData $data, OpenMonthAction $action): RedirectResponse
    {
        $action->handle($data->month);

        return back();
    }

    public function destroy(PaymentMonth $month, UndoMonthOpeningAction $action): RedirectResponse
    {
        $action->handle($month);

        return back();
    }
}
