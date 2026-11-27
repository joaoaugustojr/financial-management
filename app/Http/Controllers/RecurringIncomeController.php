<?php

namespace App\Http\Controllers;

use App\Actions\RecurringIncomes\DeleteRecurringIncomeAction;
use App\Actions\RecurringIncomes\ListRecurringIncomesAction;
use App\Actions\RecurringIncomes\SaveRecurringIncomeAction;
use App\Actions\RecurringIncomes\SetRecurringIncomeActiveAction;
use App\Data\RecurringIncomes\RecurringIncomeData;
use App\Data\RecurringIncomes\SaveRecurringIncomeData;
use App\Models\RecurringIncome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecurringIncomeController extends Controller
{
    public function index(ListRecurringIncomesAction $action): Response
    {
        return Inertia::render('recurring-incomes/Index', [
            'incomes' => $action->handle()->map(RecurringIncomeData::fromModel(...))->values(),
        ]);
    }

    public function store(SaveRecurringIncomeData $data, SaveRecurringIncomeAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(RecurringIncome $recurringIncome, SaveRecurringIncomeData $data, SaveRecurringIncomeAction $action): RedirectResponse
    {
        $action->handle($data, $recurringIncome);

        return back();
    }

    public function toggle(Request $request, RecurringIncome $recurringIncome, SetRecurringIncomeActiveAction $action): RedirectResponse
    {
        $action->handle($recurringIncome, $request->boolean('active'));

        return back();
    }

    public function destroy(RecurringIncome $recurringIncome, DeleteRecurringIncomeAction $action): RedirectResponse
    {
        $action->handle($recurringIncome);

        return back();
    }
}
