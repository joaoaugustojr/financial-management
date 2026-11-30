<?php

namespace App\Models\Concerns;

use App\Models\Person;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How a card charge is classified: its subcategory, who it is for, and who pays it
 * back. Columns: subcategory_id, person_id, reimbursed_by_id (all nullable on transactions).
 *
 * @property int|null $subcategory_id
 * @property int|null $person_id
 * @property int|null $reimbursed_by_id
 */
trait HasCardClassification
{
    /**
     * @return array{subcategory_id: int|null, person_id: int|null, reimbursed_by_id: int|null}
     */
    public function cardClassificationAttributes(): array
    {
        return [
            'subcategory_id' => $this->subcategory_id,
            'person_id' => $this->person_id,
            'reimbursed_by_id' => $this->reimbursed_by_id,
        ];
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
     * @return BelongsTo<Person, $this>
     */
    public function reimbursedBy(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'reimbursed_by_id');
    }
}
