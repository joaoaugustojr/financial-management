<?php

namespace App\Models;

use App\Enums\InstallmentOrigin;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasClassification;
use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Database\Factories\InstallmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
 * @property int|null $reimbursed_by_id who pays a manual plan back (card plans: see reimburserId())
 * @property int|null $latest_reimbursed_by_id with withLatestParcel(): who pays back the latest imported parcel
 * @property int|null $latest_installment_number with withLatestParcel()
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'subcategory_id', 'person_id', 'reimbursed_by_id', 'payment_source_id', 'installment_cents', 'installments_count', 'first_month', 'due_day'])]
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
     * Who pays the plan back, keeping it out of my expenses: set by hand on a manual plan,
     * the latest imported parcel's on a card plan (query it `withLatestParcel()`).
     */
    public function reimburserId(): ?int
    {
        return $this->reimbursed_by_id ?? $this->latest_reimbursed_by_id;
    }

    /**
     * Adds the latest imported parcel's "reembolsado por" and number. Whoever pays that
     * parcel back pays the plan: it is out of my expenses and its next parcels are owed to me.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithLatestParcel(Builder $query): void
    {
        $latest = fn (string $column) => CardTransaction::query()
            ->select($column)
            ->whereColumn('installment_plan_id', 'installment_plans.id')
            ->orderByDesc('installment_number')
            ->limit(1);

        $query->addSelect([
            'latest_reimbursed_by_id' => $latest('reimbursed_by_id'),
            'latest_installment_number' => $latest('installment_number'),
        ]);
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
