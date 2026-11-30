<?php

namespace App\Models;

use App\Enums\BillStatus;
use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\CardStatementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One credit card's invoice in a payment month. It is paid like a bill; its amount is
 * the sum of its transactions, never stored.
 *
 * @property int $id
 * @property int $account_id
 * @property CarbonImmutable $payment_month
 * @property int $payment_source_id
 * @property CarbonImmutable $due_date
 * @property int|null $paid_cents
 * @property CarbonImmutable|null $paid_on
 * @property int|null $transactions_sum_amount_cents
 * @property int|null $transactions_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payment_month', 'payment_source_id', 'due_date', 'paid_cents', 'paid_on'])]
class CardStatement extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<CardStatementFactory> */
    use HasFactory;

    public function status(CarbonImmutable $today): BillStatus
    {
        return match (true) {
            $this->paid_on !== null => BillStatus::Paid,
            $this->due_date->lt($today) => BillStatus::Overdue,
            default => BillStatus::Pending,
        };
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWithTotals(Builder $query): void
    {
        $query->with('paymentSource')->withSum('transactions', 'amount_cents')->withCount('transactions');
    }

    /**
     * @return BelongsTo<PaymentSource, $this>
     */
    public function paymentSource(): BelongsTo
    {
        return $this->belongsTo(PaymentSource::class);
    }

    /**
     * @return HasMany<CardTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(CardTransaction::class);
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
        ];
    }
}
