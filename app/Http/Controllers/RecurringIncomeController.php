<?php

namespace App\Http\Controllers;

use App\Actions\RecurringIncomes\ListRecurringIncomesAction;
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

    public function store(SaveRecurringIncomeData $data): RedirectResponse
    {
        RecurringIncome::create($data->toArray());

        return back();
    }

    public function update(RecurringIncome $recurringIncome, SaveRecurringIncomeData $data): RedirectResponse
    {
        $recurringIncome->update($data->toArray());

        return back();
    }

    public function active(Request $request, RecurringIncome $recurringIncome): RedirectResponse
    {
        $recurringIncome->update(['is_active' => $request->boolean('active')]);

        return back();
    }

    public function destroy(RecurringIncome $recurringIncome): RedirectResponse
    {
        $recurringIncome->delete();

        return back();
    }
}
