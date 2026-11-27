<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone an expense is for, or who reimburses a charge made on my card.
 *
 * @property int $id
 * @property int $account_id
 * @property string $name
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'archived_at'])]
class Person extends Model
{
    use BelongsToAccount;

    /** @use HasFactory<PersonFactory> */
    use HasFactory;

    protected $table = 'people';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }
}
