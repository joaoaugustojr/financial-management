<?php

namespace App\Actions\PaymentSources;

use App\Enums\PaymentKind;
use App\Models\Account;
use App\Models\PaymentSource;
use App\Support\Tenancy\CurrentAccount;

class CreateDefaultPaymentSourcesAction
{
    private const DEFAULTS = [
        'Boleto' => PaymentKind::Boleto,
        'PIX' => PaymentKind::Pix,
        'Débito automático' => PaymentKind::AutoDebit,
        'Dinheiro' => PaymentKind::Cash,
    ];

    public function __construct(
        private CurrentAccount $currentAccount,
    ) {}

    public function handle(Account $account): void
    {
        $this->currentAccount->runAs($account->id, function (): void {
            foreach (self::DEFAULTS as $name => $kind) {
                PaymentSource::create(['name' => $name, 'kind' => $kind]);
            }
        });
    }
}
