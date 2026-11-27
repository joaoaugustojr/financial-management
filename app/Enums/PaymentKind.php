<?php

namespace App\Enums;

enum PaymentKind: string
{
    case CreditCard = 'credit_card';
    case Boleto = 'boleto';
    case Pix = 'pix';
    case AutoDebit = 'auto_debit';
    case Cash = 'cash';
}
