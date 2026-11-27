<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\BelongsToAccount;
use Database\Factories\SubcategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $account_id
 * @property int $category_id
 * @property string $name
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['category_id', 'name', 'position'])]
class Subcategory extends Model
{
    use Archivable;
    use BelongsToAccount;

    /** @use HasFactory<SubcategoryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Subcategory $subcategory): void {
            $subcategory->position ??= (static::where('category_id', $subcategory->category_id)->max('position') ?? -1) + 1;
        });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
