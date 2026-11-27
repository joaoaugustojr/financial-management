<?php

namespace App\Http\Controllers;

use App\Actions\RecurringBills\ListRecurringBillsAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\RecurringBills\RecurringBillData;
use App\Data\RecurringBills\SaveRecurringBillData;
use App\Models\RecurringBill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecurringBillController extends Controller
{
    public function index(ListRecurringBillsAction $action, ListFormOptionsAction $options): Response
    {
        return Inertia::render('recurring-bills/Index', [
            'bills' => $action->handle()->map(RecurringBillData::fromModel(...))->values(),
            ...$options->handle(),
        ]);
    }

    public function store(SaveRecurringBillData $data): RedirectResponse
    {
        RecurringBill::create($data->toArray());

        return back();
    }

    public function update(RecurringBill $recurringBill, SaveRecurringBillData $data): RedirectResponse
    {
        $recurringBill->update($data->toArray());

        return back();
    }

    public function active(Request $request, RecurringBill $recurringBill): RedirectResponse
    {
        $recurringBill->update(['is_active' => $request->boolean('active')]);

        return back();
    }

    /**
     * Months already opened keep their own copy of the bill, so history is untouched.
     */
    public function destroy(RecurringBill $recurringBill): RedirectResponse
    {
        $recurringBill->delete();

        return back();
    }
}
