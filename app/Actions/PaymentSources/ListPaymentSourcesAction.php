<?php

namespace App\Actions\PaymentSources;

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
            ->when(! $withArchived, fn ($query) => $query->whereNull('archived_at'))
            ->orderByRaw("kind = 'credit_card' desc")
            ->orderBy('name')
            ->get();
    }
}
