<?php

namespace App\Models\Concerns;

use App\Enums\BillStatus;
use Carbon\CarbonImmutable;

/**
 * Something paid by a due date: paid once it has a payment date, overdue after the due
 * date, pending until then. The status is never stored. Columns: due_date, paid_on.
 *
 * @property CarbonImmutable $due_date
 * @property CarbonImmutable|null $paid_on
 */
trait HasPaymentStatus
{
    public function status(CarbonImmutable $today): BillStatus
    {
        return match (true) {
            $this->paid_on !== null => BillStatus::Paid,
            $this->due_date->lt($today) => BillStatus::Overdue,
            default => BillStatus::Pending,
        };
    }
}
