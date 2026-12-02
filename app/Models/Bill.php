<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasClassification;
use App\Models\Concerns\HasPaymentStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A bill to pay in one payment month: copied from a recurring bill or a manual
 * installment plan when the month opens, or added by hand.
 *
 * @property int $id
 * @property int $account_id
 * @property CarbonImmutable $payment_month
 * @property string $name
 * @property int $expected_cents
 * @property int|null $paid_cents
 * @property CarbonImmutable $due_date
 * @property CarbonImmutable|null $paid_on
 * @property Carbon|null $auto_debited_at
 * @property string|null $boleto_line
 * @property int|null $recurring_bill_id
 * @property int|null $installment_plan_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payment_month', 'name', 'subcategory_id', 'person_id', 'payment_source_id', 'expected_cents', 'paid_cents', 'due_date', 'paid_on', 'boleto_line', 'recurring_bill_id', 'installment_plan_id'])]
class Bill extends Model
{
    use BelongsToAccount;
    use HasClassification;

    /** @use HasFactory<BillFactory> */
    use HasFactory;

    use HasPaymentStatus;

    /**
     * amountCents() as SQL, for sums and sorting in the database.
     */
    public const AMOUNT_SQL = 'coalesce(paid_cents, expected_cents)';

    /**
     * What the month counts: the real amount once settled, the expected one until then.
     */
    public function amountCents(): int
    {
        return $this->paid_cents ?? $this->expected_cents;
    }

    /**
     * @return BelongsTo<RecurringBill, $this>
     */
    public function recurringBill(): BelongsTo
    {
        return $this->belongsTo(RecurringBill::class);
    }

    /**
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function installmentPlan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_month' => 'immutable_date',
            'due_date' => 'immutable_date',
            'paid_on' => 'immutable_date',
            'auto_debited_at' => 'datetime',
        ];
    }
}
