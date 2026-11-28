<?php

namespace App\Http\Controllers;

use App\Data\Bills\PayBillData;
use App\Models\Bill;
use Illuminate\Http\RedirectResponse;

class BillController extends Controller
{
    /**
     * Also undoes an auto-debit that did not happen: empty amount and date set the bill back to unpaid.
     */
    public function paid(Bill $bill, PayBillData $data): RedirectResponse
    {
        $bill->update($data->toArray());

        return back();
    }
}
