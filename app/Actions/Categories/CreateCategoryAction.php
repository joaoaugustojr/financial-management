<?php

namespace App\Actions\Categories;

use App\Data\Categories\SaveCategoryData;
use App\Models\Category;

class CreateCategoryAction
{
    public function handle(SaveCategoryData $data): Category
    {
        return Category::create([
            'name' => $data->name,
            'icon' => $data->icon,
            'position' => (Category::max('position') ?? -1) + 1,
        ]);
    }
}
