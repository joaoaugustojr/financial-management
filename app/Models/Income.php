<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\IncomeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Income expected in one payment month: copied from a recurring income when the
 * month opens, or added by hand.
 *
 * @property int $id
 * @property int $account_id
 * @property CarbonImmutable $payment_month
 * @property string $name
 * @property int $expected_cents
 * @property int|null $received_cents
 * @property CarbonImmutable|null $expected_on
 * @property CarbonImmutable|null $received_on
 * @property int|null $recurring_income_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payment_month', 'name', 'expected_cents', 'received_cents', 'expected_on', 'received_on', 'recurring_income_id'])]
class Income extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<IncomeFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<RecurringIncome, $this>
     */
    public function recurringIncome(): BelongsTo
    {
        return $this->belongsTo(RecurringIncome::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_month' => 'immutable_date',
            'expected_on' => 'immutable_date',
            'received_on' => 'immutable_date',
        ];
    }
}
