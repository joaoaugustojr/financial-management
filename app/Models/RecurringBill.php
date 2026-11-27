<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\RecurringBillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A bill that shows up in every opened month while active (energy, internet…).
 *
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property int $subcategory_id
 * @property int|null $person_id
 * @property int $payment_source_id
 * @property int $expected_cents
 * @property int $due_day
 * @property CarbonImmutable $starts_month
 * @property CarbonImmutable|null $ends_month
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'subcategory_id', 'person_id', 'payment_source_id', 'expected_cents', 'due_day', 'starts_month', 'ends_month', 'is_active'])]
class RecurringBill extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<RecurringBillFactory> */
    use HasFactory;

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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_month' => 'immutable_date',
            'ends_month' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }
}
