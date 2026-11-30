<?php

namespace App\Actions\Receivables;

use App\Data\Receivables\SaveRepaymentData;
use App\Models\Repayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

class RegisterRepaymentAction
{
    public function __construct(private ListDebtorsAction $debtors) {}

    public function handle(SaveRepaymentData $data, CarbonImmutable $today): Repayment
    {
        $openCents = $this->debtors->handle($today)->firstWhere('id', $data->personId)->openCents ?? 0;

        if ($data->amountCents > $openCents) {
            throw ValidationException::withMessages(['amount' => $openCents > 0
                ? 'O valor passa do que a pessoa deve ('.Number::currency($openCents / 100, in: 'BRL', locale: 'pt_BR').').'
                : 'Esta pessoa não deve nada.']);
        }

        return Repayment::create($data->toArray());
    }
}
