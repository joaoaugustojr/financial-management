<?php

namespace App\Http\Controllers;

use App\Actions\Months\OpenMonthAction;
use App\Actions\Months\ShowMonthAction;
use App\Actions\Months\UndoMonthOpeningAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\Months\OpenMonthData;
use App\Models\PaymentMonth;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MonthController extends Controller
{
    public function current(): RedirectResponse
    {
        return to_route('months.show', CarbonImmutable::today()->format('Y-m'));
    }

    public function show(string $period, ShowMonthAction $action, ListFormOptionsAction $options): Response
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $period);

        return Inertia::render('months/Show', [
            'month' => $period,
            'previousMonth' => $month->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->addMonthNoOverflow()->format('Y-m'),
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
