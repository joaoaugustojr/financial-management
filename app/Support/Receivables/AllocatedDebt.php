<?php

namespace App\Support\Receivables;

use App\Enums\ReceivableStatus;

final readonly class AllocatedDebt
{
    public function __construct(
        public Debt $debt,
        public int $receivedCents,
        public ReceivableStatus $status,
    ) {}

    public function openCents(): int
    {
        return max(0, $this->debt->amountCents - $this->receivedCents);
    }
}
