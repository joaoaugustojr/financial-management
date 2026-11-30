<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money I lent someone, entered by hand. Overdue once the agreed date passes with a balance open.
 *
 * @property int $id
 * @property int $account_id
 * @property int $person_id
 * @property string $description
 * @property int $amount_cents
 * @property CarbonImmutable $lent_on
 * @property CarbonImmutable|null $due_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['person_id', 'description', 'amount_cents', 'lent_on', 'due_on'])]
class Loan extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<LoanFactory> */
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
            'lent_on' => 'immutable_date',
            'due_on' => 'immutable_date',
        ];
    }
}
