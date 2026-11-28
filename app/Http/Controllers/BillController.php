<?php

namespace App\Http\Controllers;

use App\Data\Bills\PayBillData;
use App\Data\Months\SaveBillData;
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

    /**
     * Also undoes an auto-debit that did not happen: empty amount and date set the bill back to unpaid.
     */
    public function paid(Bill $bill, PayBillData $data): RedirectResponse
    {
        $bill->update($data->toArray());

        return back();
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        $bill->delete();

        return back();
    }
}
