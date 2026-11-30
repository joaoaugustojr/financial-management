<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasCardClassification;
use Database\Factories\DescriptionLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The categorization memory: a normalized card description and how it was last
 * categorized, applied to new transactions on the next import.
 *
 * @property int $id
 * @property int $account_id
 * @property string $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['description', 'subcategory_id', 'person_id', 'reimbursed_by_id'])]
class DescriptionLink extends Model
{
    use BelongsToAccount;
    use HasCardClassification;

    /** @use HasFactory<DescriptionLinkFactory> */
    use HasFactory;
}
