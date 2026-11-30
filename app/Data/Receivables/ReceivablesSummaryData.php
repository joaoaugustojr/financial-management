<?php

namespace App\Data\Receivables;

use Spatie\LaravelData\Data;

class ReceivablesSummaryData extends Data
{
    public function __construct(
        public string $month,
        public int $openCents,
        public int $debtorsCount,
        public int $overdueCents,
        public int $receivedThisMonthCents,
        public int $repaymentsThisMonthCount,
        public int $onCardsThisMonthCents,
    ) {}
}
