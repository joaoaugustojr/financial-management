<?php

namespace App\Enums;

enum PaymentKind: string
{
    case CreditCard = 'credit_card';
    case Boleto = 'boleto';
    case Pix = 'pix';
    case AutoDebit = 'auto_debit';
    case Cash = 'cash';

    public function isCard(): bool
    {
        return $this === self::CreditCard;
    }
}
