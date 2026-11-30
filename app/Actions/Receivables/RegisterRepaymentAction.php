<?php

namespace App\Actions\Receivables;

use App\Data\Receivables\SaveRepaymentData;
use App\Models\CardTransaction;
use App\Models\Loan;
use App\Models\Repayment;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

class RegisterRepaymentAction
{
    /**
     * Records money a person paid back. It can't pass what they still owe: their
     * "reembolsado por" card charges plus their loans, minus what they already paid.
     */
    public function handle(SaveRepaymentData $data): Repayment
    {
        $openCents = (int) CardTransaction::where('reimbursed_by_id', $data->personId)->sum('amount_cents')
            + (int) Loan::where('person_id', $data->personId)->sum('amount_cents')
            - (int) Repayment::where('person_id', $data->personId)->sum('amount_cents');

        if ($data->amountCents > $openCents) {
            throw ValidationException::withMessages(['amount' => $openCents > 0
                ? 'O valor passa do que a pessoa deve ('.Number::currency($openCents / 100, in: 'BRL', locale: 'pt_BR').').'
                : 'Esta pessoa não deve nada.']);
        }

        return Repayment::create($data->toArray());
    }
}
