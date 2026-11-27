<?php

namespace App\Actions\Categories;

use App\Data\Categories\SaveCategoryData;
use App\Models\Category;

class UpdateCategoryAction
{
    public function handle(Category $category, SaveCategoryData $data): Category
    {
        $category->update([
            'name' => $data->name,
            'icon' => $data->icon,
        ]);

        return $category;
    }
}
