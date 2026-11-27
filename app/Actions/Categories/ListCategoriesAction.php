<?php

namespace App\Actions\Categories;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ListCategoriesAction
{
    /**
     * @return Collection<int, Category>
     */
    public function handle(bool $withArchived = false): Collection
    {
        return Category::query()
            ->when(! $withArchived, fn ($query) => $query->whereNull('archived_at'))
            ->with(['subcategories' => function (HasMany $query) use ($withArchived): void {
                /** @var HasMany<Subcategory, Category> $query */
                $query->when(! $withArchived, fn ($query) => $query->whereNull('archived_at'))
                    ->orderBy('position')
                    ->orderBy('id');
            }])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
