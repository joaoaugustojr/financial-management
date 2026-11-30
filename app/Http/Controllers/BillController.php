<?php

namespace App\Http\Controllers;

use App\Data\Months\SaveBillData;
use App\Data\Months\SettleData;
use App\Models\Bill;
use App\Models\PaymentMonth;
use Illuminate\Http\RedirectResponse;

class BillController extends Controller
{
    public function store(PaymentMonth $month, SaveBillData $data): RedirectResponse
    {
        $month->bills()->create($data->toArray());

        return back();
    }

    public function update(Bill $bill, SaveBillData $data): RedirectResponse
    {
        $bill->update($data->toArray());

        return back();
    }

    public function paid(Bill $bill, SettleData $data): RedirectResponse
    {
        $bill->update(['paid_cents' => $data->amountCents, 'paid_on' => $data->on]);

        return back();
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        $bill->delete();

        return back();
    }
}
