<?php

namespace App\Data\Receivables;

use App\Models\Repayment;
use Spatie\LaravelData\Data;

class RepaymentData extends Data
{
    public function __construct(
        public int $id,
        public string $personName,
        public int $amountCents,
        public string $receivedOn,
    ) {}

    public static function fromModel(Repayment $repayment): self
    {
        return new self($repayment->id, $repayment->person->name, $repayment->amount_cents, $repayment->received_on->toDateString());
    }
}
