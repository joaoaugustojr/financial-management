<?php

namespace App\Http\Controllers;

use App\Actions\CardTransactions\CategorizeTransactionsAction;
use App\Data\CardTransactions\CategorizeTransactionsData;
use Illuminate\Http\RedirectResponse;

class CardTransactionController extends Controller
{
    public function categorize(CategorizeTransactionsData $data, CategorizeTransactionsAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }
}
