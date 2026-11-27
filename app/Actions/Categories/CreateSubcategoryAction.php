<?php

namespace App\Actions\Categories;

use App\Data\Categories\SaveSubcategoryData;
use App\Models\Category;
use App\Models\Subcategory;

class CreateSubcategoryAction
{
    public function handle(Category $category, SaveSubcategoryData $data): Subcategory
    {
        return $category->subcategories()->create([
            'name' => $data->name,
            'position' => ($category->subcategories()->max('position') ?? -1) + 1,
        ]);
    }
}
