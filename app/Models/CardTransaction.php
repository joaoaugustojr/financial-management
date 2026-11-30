<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasCardClassification;
use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Database\Factories\CardTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A purchase, fee or refund imported from a card statement file.
 *
 * @property int $id
 * @property int $account_id
 * @property int $card_statement_id
 * @property CarbonImmutable $posted_on
 * @property string $description
 * @property int $amount_cents
 * @property int|null $installment_number
 * @property int|null $installments_count
 * @property int $occurrence
 * @property bool $is_from_link
 * @property int|null $installment_plan_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['card_statement_id', 'posted_on', 'description', 'amount_cents', 'installment_number', 'installments_count', 'occurrence', 'subcategory_id', 'person_id', 'reimbursed_by_id', 'is_from_link'])]
class CardTransaction extends Model
{
    use BelongsToAccount;
    use HasCardClassification;

    /** @use HasFactory<CardTransactionFactory> */
    use HasFactory;

    /**
     * My own spending: charges nobody pays back.
     *
     * @param  Builder<static>  $query
     */
    public function scopeMine(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('reimbursed_by_id'));
    }

    /**
     * Charges someone else put on my card and pays back.
     *
     * @param  Builder<static>  $query
     */
    public function scopeThirdParty(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('reimbursed_by_id'));
    }

    public function installmentLabel(): ?string
    {
        return $this->installment_number === null ? null : InstallmentSchedule::label($this->installment_number, (int) $this->installments_count);
    }

    /**
     * @return BelongsTo<CardStatement, $this>
     */
    public function statement(): BelongsTo
    {
        return $this->belongsTo(CardStatement::class, 'card_statement_id');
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
            'posted_on' => 'immutable_date',
            'is_from_link' => 'boolean',
        ];
    }
}
