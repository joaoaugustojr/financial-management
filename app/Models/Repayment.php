<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\RepaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money someone paid back. It is not tied to one debt: it pays off the oldest first.
 *
 * @property int $id
 * @property int $account_id
 * @property int $person_id
 * @property int $amount_cents
 * @property CarbonImmutable $received_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['person_id', 'amount_cents', 'received_on'])]
class Repayment extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<RepaymentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_on' => 'immutable_date',
        ];
    }
}
