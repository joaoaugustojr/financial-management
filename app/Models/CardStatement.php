<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasPaymentStatus;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;
use Database\Factories\CardStatementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One credit card's invoice in a payment month. It is paid like a bill; its amount is
 * the sum of its transactions, never stored (only the down payment when it was split).
 *
 * @property int $id
 * @property int $account_id
 * @property CarbonImmutable $payment_month
 * @property int $payment_source_id
 * @property CarbonImmutable $due_date
 * @property int|null $paid_cents
 * @property CarbonImmutable|null $paid_on
 * @property int|null $down_payment_cents
 * @property int|null $split_plan_id
 * @property int|null $transactions_sum_amount_cents
 * @property int|null $transactions_count
 * @property int|null $third_party_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payment_month', 'payment_source_id', 'due_date', 'paid_cents', 'paid_on', 'down_payment_cents', 'split_plan_id'])]
class CardStatement extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<CardStatementFactory> */
    use HasFactory;

    use HasPaymentStatus;

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWithTotals(Builder $query): void
    {
        $query->with(['paymentSource', 'splitPlan.subcategory'])
            ->withSum('transactions', 'amount_cents')
            ->withSum(['transactions as third_party_cents' => fn ($query) => $query->thirdParty()], 'amount_cents')
            ->withCount('transactions');
    }

    /**
     * @return BelongsTo<PaymentSource, $this>
     */
    public function paymentSource(): BelongsTo
    {
        return $this->belongsTo(PaymentSource::class);
    }

    /**
     * The invoice-split plan when this invoice was paid in installments.
     *
     * @return BelongsTo<InstallmentPlan, $this>
     */
    public function splitPlan(): BelongsTo
    {
        return $this->belongsTo(InstallmentPlan::class, 'split_plan_id');
    }

    /**
     * What this month pays: the down payment of a split invoice, the full total otherwise.
     */
    public function expectedCents(int $totalCents): int
    {
        return $this->down_payment_cents ?? $totalCents;
    }

    /**
     * The part of a split invoice left for the next months.
     */
    public function deferredCents(int $totalCents): int
    {
        return $this->down_payment_cents === null ? 0 : $totalCents - $this->down_payment_cents;
    }

    /**
     * What split invoices leave for the next months, per payment month.
     *
     * @param  iterable<CarbonImmutable>  $months
     * @return array<string, int> month ("2027-01") → cents
     */
    public static function deferredCentsByMonth(iterable $months): array
    {
        return static::query()
            ->whereIn('payment_month', $months)
            ->whereNotNull('down_payment_cents')
            ->withSum('transactions', 'amount_cents')
            ->get()
            ->groupBy(fn (self $statement) => Month::format($statement->payment_month))
            ->map(fn (Collection $statements) => (int) $statements->sum(
                fn (self $statement) => $statement->deferredCents((int) $statement->transactions_sum_amount_cents),
            ))
            ->all();
    }

    /**
     * Why this invoice cannot be paid in installments, or null when it can.
     */
    public function splitRefusal(int $totalCents): ?string
    {
        return match (true) {
            $this->split_plan_id !== null => 'Esta fatura já está parcelada.',
            $this->paid_on !== null => 'Desfaça o pagamento da fatura antes de parcelar.',
            $totalCents <= 0 => 'Esta fatura não tem valor a parcelar.',
            default => null,
        };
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
