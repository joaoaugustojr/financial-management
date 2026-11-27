<?php

namespace App\Actions\PaymentSources;

use App\Enums\PaymentKind;
use App\Models\PaymentSource;
use Illuminate\Database\Eloquent\Collection;

class ListPaymentSourcesAction
{
    /**
     * @return Collection<int, PaymentSource>
     */
    public function handle(bool $withArchived = false): Collection
    {
        return PaymentSource::query()
            ->when(! $withArchived, fn ($query) => $query->withoutArchived())
            ->orderByRaw('kind = ? desc', [PaymentKind::CreditCard->value])
            ->orderBy('name')
            ->get();
    }
}
