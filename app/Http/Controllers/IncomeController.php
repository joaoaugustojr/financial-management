<?php

namespace App\Http\Controllers;

use App\Data\Months\SaveIncomeData;
use App\Data\Months\SettleData;
use App\Models\Income;
use App\Models\PaymentMonth;
use Illuminate\Http\RedirectResponse;

class IncomeController extends Controller
{
    public function store(PaymentMonth $month, SaveIncomeData $data): RedirectResponse
    {
        $month->incomes()->create($data->toArray());

        return back();
    }

    public function update(Income $income, SaveIncomeData $data): RedirectResponse
    {
        $income->update($data->toArray());

        return back();
    }

    public function received(Income $income, SettleData $data): RedirectResponse
    {
        $income->update(['received_cents' => $data->amountCents, 'received_on' => $data->on]);

        return back();
    }

    public function destroy(Income $income): RedirectResponse
    {
        $income->delete();

        return back();
    }
}
