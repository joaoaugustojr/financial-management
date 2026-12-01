<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasClassification;
use Carbon\CarbonImmutable;
use Database\Factories\RecurringBillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A bill that shows up in every opened month while active (energy, internet…).
 *
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property int|null $reimbursed_by_id who pays it back when it is charged on my card
 * @property int $expected_cents
 * @property int $due_day
 * @property CarbonImmutable $starts_month
 * @property CarbonImmutable|null $ends_month
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'subcategory_id', 'person_id', 'reimbursed_by_id', 'payment_source_id', 'expected_cents', 'due_day', 'starts_month', 'ends_month', 'is_active'])]
class RecurringBill extends Model
{
    use BelongsToAccount;
    use HasClassification;

    /** @use HasFactory<RecurringBillFactory> */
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
