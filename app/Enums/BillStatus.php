<?php

namespace App\Enums;

enum BillStatus: string
{
    case Paid = 'paid';
    case Pending = 'pending';
    case Overdue = 'overdue';
}
