<?php

namespace App\Http\Controllers;

use App\Data\Receivables\SaveLoanData;
use App\Models\Loan;
use Illuminate\Http\RedirectResponse;

class LoanController extends Controller
{
    public function store(SaveLoanData $data): RedirectResponse
    {
        Loan::create($data->toArray());

        return back();
    }

    public function update(Loan $loan, SaveLoanData $data): RedirectResponse
    {
        $loan->update($data->toArray());

        return back();
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        $loan->delete();

        return back();
    }
}
