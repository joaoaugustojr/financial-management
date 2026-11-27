<?php

namespace App\Http\Controllers;

use App\Actions\RecurringBills\DeleteRecurringBillAction;
use App\Actions\RecurringBills\ListRecurringBillsAction;
use App\Actions\RecurringBills\SaveRecurringBillAction;
use App\Actions\RecurringBills\SetRecurringBillActiveAction;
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

    public function store(SaveRecurringBillData $data, SaveRecurringBillAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(RecurringBill $recurringBill, SaveRecurringBillData $data, SaveRecurringBillAction $action): RedirectResponse
    {
        $action->handle($data, $recurringBill);

        return back();
    }

    public function toggle(Request $request, RecurringBill $recurringBill, SetRecurringBillActiveAction $action): RedirectResponse
    {
        $action->handle($recurringBill, $request->boolean('active'));

        return back();
    }

    public function destroy(RecurringBill $recurringBill, DeleteRecurringBillAction $action): RedirectResponse
    {
        $action->handle($recurringBill);

        return back();
    }
}
