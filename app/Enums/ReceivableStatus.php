<?php

namespace App\Enums;

enum ReceivableStatus: string
{
    case Received = 'received';
    case Partial = 'partial';
    case Pending = 'pending';
    case Overdue = 'overdue';
    case Expected = 'expected';
}
