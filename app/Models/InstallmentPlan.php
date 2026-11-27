<?php

namespace App\Models;

use App\Enums\InstallmentOrigin;
use App\Models\Concerns\BelongsToAccount;
use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Database\Factories\InstallmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $account_id
 * @property InstallmentOrigin $origin
 * @property string $name
 * @property int $subcategory_id
 * @property int|null $person_id
 * @property int $payment_source_id
 * @property int $installment_cents
 * @property int $installments_count
 * @property CarbonImmutable $first_month
 * @property int|null $due_day
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'subcategory_id', 'person_id', 'payment_source_id', 'installment_cents', 'installments_count', 'first_month', 'due_day'])]
class InstallmentPlan extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<InstallmentPlanFactory> */
    use HasFactory;

    public function schedule(): InstallmentSchedule
    {
        return new InstallmentSchedule($this->first_month, $this->installments_count);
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => InstallmentOrigin::class,
            'first_month' => 'immutable_date',
        ];
    }
}
