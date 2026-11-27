<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Carbon\CarbonImmutable;
use Database\Factories\RecurringIncomeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Income that shows up in every opened month while active (salary, retainer…).
 *
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property int $expected_cents
 * @property int $day_of_month
 * @property CarbonImmutable $starts_month
 * @property CarbonImmutable|null $ends_month
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'expected_cents', 'day_of_month', 'starts_month', 'ends_month', 'is_active'])]
class RecurringIncome extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<RecurringIncomeFactory> */
    use HasFactory;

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
