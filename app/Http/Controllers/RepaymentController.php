<?php

namespace App\Http\Controllers;

use App\Actions\Receivables\RegisterRepaymentAction;
use App\Data\Receivables\SaveRepaymentData;
use App\Models\Repayment;
use Illuminate\Http\RedirectResponse;

class RepaymentController extends Controller
{
    public function store(SaveRepaymentData $data, RegisterRepaymentAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function destroy(Repayment $repayment): RedirectResponse
    {
        $repayment->delete();

        return back();
    }
}
