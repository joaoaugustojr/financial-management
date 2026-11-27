<?php

namespace App\Actions\Categories;

use App\Models\Category;

class SetCategoryArchivedAction
{
    public function handle(Category $category, bool $archived): Category
    {
        $category->update(['archived_at' => $archived ? now() : null]);

        return $category;
    }
}
