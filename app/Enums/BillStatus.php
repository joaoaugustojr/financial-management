<?php

namespace App\Enums;

enum BillStatus: string
{
    case Paid = 'paid';
    case Pending = 'pending';

    /** Pending with the due date already behind us. */
    case Overdue = 'overdue';
}
