<?php

namespace App\Actions\PaymentSources;

use App\Models\PaymentSource;

class SetPaymentSourceArchivedAction
{
    public function handle(PaymentSource $source, bool $archived): PaymentSource
    {
        $source->update(['archived_at' => $archived ? now() : null]);

        return $source;
    }
}
