<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentMonthFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An opened payment month. Its bills and incomes are the month's own copies.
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
     * URLs carry the month as YYYY-MM (resolved in routes/web.php), not the id.
     */
    public function getRouteKeyName(): string
    {
        return 'payment_month';
    }

    public function getRouteKey(): string
    {
        return $this->payment_month->format('Y-m');
    }

    /**
     * Matches on payment_month only; the account scope keeps it per tenant, so never load it unscoped.
     *
     * @return HasMany<Bill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'payment_month', 'payment_month');
    }

    /**
     * Matches on payment_month only; the account scope keeps it per tenant, so never load it unscoped.
     *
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
