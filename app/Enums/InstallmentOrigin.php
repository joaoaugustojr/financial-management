<?php

namespace App\Enums;

enum InstallmentOrigin: string
{
    /** Typed in the registry; every opened month gets its own payable. */
    case Manual = 'manual';

    /** Detected from a card statement ("LOJA X 2/3"); lives inside the card invoice. */
    case Card = 'card';

    /** A card invoice paid in installments; parcels land in the next invoices. */
    case InvoiceSplit = 'invoice_split';
}
