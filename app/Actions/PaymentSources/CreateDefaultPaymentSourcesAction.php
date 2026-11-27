<?php

namespace App\Actions\PaymentSources;

use App\Enums\PaymentKind;
use App\Models\Account;
use App\Models\PaymentSource;

class CreateDefaultPaymentSourcesAction
{
    private const DEFAULTS = [
        'Boleto' => PaymentKind::Boleto,
        'PIX' => PaymentKind::Pix,
        'Débito automático' => PaymentKind::AutoDebit,
        'Dinheiro' => PaymentKind::Cash,
    ];

    public function handle(Account $account): void
    {
        foreach (self::DEFAULTS as $name => $kind) {
            $source = new PaymentSource(['name' => $name, 'kind' => $kind]);
            $source->account_id = $account->id;
            $source->save();
        }
    }
}
