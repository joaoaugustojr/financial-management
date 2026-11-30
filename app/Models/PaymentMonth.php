<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Support\Months\Month;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentMonthFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An opened payment month. Its bills, incomes and card statements are the month's own copies; they match
 * on payment_month only and the account scope keeps them per tenant, so never load them unscoped.
 *
 * @property int $id
 * @property int $account_id
 * @property CarbonImmutable $payment_month
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['payment_month'])]
class PaymentMonth extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<PaymentMonthFactory> */
    use HasFactory;

    /**
     * URLs carry the month as YYYY-MM, not the id; Wayfinder types the route parameter from this.
     */
    public function getRouteKeyName(): string
    {
        return 'payment_month';
    }

    public function getRouteKey(): string
    {
        return Month::format($this->payment_month);
    }

    /**
     * @param  string  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->where('payment_month', Month::parse($value))->first();
    }

    /**
     * @return HasMany<Bill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'payment_month', 'payment_month');
    }

    /**
     * @return HasMany<CardStatement, $this>
     */
    public function cardStatements(): HasMany
    {
        return $this->hasMany(CardStatement::class, 'payment_month', 'payment_month');
    }

    /**
     * @return HasMany<Income, $this>
     */
    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class, 'payment_month', 'payment_month');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_month' => 'immutable_date',
        ];
    }
}
