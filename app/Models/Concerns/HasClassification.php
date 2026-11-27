<?php

namespace App\Models\Concerns;

use App\Models\PaymentSource;
use App\Models\Person;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money that is classified: which subcategory it belongs to, who it is for, and
 * how it is paid. Columns: subcategory_id, person_id (nullable), payment_source_id.
 *
 * @property int $subcategory_id
 * @property int|null $person_id
 * @property int $payment_source_id
 */
trait HasClassification
{
    /**
     * @param  Builder<static>  $query
     */
    public function scopeWithClassification(Builder $query): void
    {
        $query->with(['subcategory.category', 'person', 'paymentSource']);
    }

    /**
     * @return BelongsTo<Subcategory, $this>
     */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<PaymentSource, $this>
     */
    public function paymentSource(): BelongsTo
    {
        return $this->belongsTo(PaymentSource::class);
    }
}
