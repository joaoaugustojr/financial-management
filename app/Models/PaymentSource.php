<?php

namespace App\Models;

use App\Enums\PaymentKind;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\PaymentSourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property PaymentKind $kind
 * @property int|null $closing_day
 * @property int|null $due_day
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'kind', 'closing_day', 'due_day', 'archived_at'])]
class PaymentSource extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<PaymentSourceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'archived_at' => 'datetime',
        ];
    }
}
