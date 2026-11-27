<?php

namespace App\Actions\PaymentSources;

use App\Data\PaymentSources\SavePaymentSourceData;
use App\Models\PaymentSource;

class SavePaymentSourceAction
{
    public function handle(SavePaymentSourceData $data, ?PaymentSource $source = null): PaymentSource
    {
        $isCard = $data->kind->isCard();

        $source ??= new PaymentSource;
        $source->fill([
            'name' => $data->name,
            'kind' => $data->kind,
            'closing_day' => $isCard ? $data->closingDay : null,
            'due_day' => $isCard ? $data->dueDay : null,
        ])->save();

        return $source;
    }
}
