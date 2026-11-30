<?php

namespace App\Models;

use App\Enums\InstallmentOrigin;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasClassification;
use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Database\Factories\InstallmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $account_id
 * @property InstallmentOrigin $origin
 * @property string $name
 * @property int $installment_cents
 * @property int $installments_count
 * @property CarbonImmutable $first_month
 * @property int|null $due_day
 * @property string|null $description_key
 * @property int|null $subcategory_id null only on card plans not categorized yet
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'subcategory_id', 'person_id', 'payment_source_id', 'installment_cents', 'installments_count', 'first_month', 'due_day'])]
class InstallmentPlan extends Model
{
    public const MAX_INSTALLMENTS = 600;

    use BelongsToAccount;
    use HasClassification;

    /** @use HasFactory<InstallmentPlanFactory> */
    use HasFactory;

    public function schedule(): InstallmentSchedule
    {
        return new InstallmentSchedule($this->first_month, $this->installments_count);
    }

    /**
     * The invoice lines of a card plan, one per parcel imported.
     *
     * @return HasMany<CardTransaction, $this>
     */
    public function cardTransactions(): HasMany
    {
        return $this->hasMany(CardTransaction::class);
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
