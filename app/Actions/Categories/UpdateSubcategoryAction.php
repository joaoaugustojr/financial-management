<?php

namespace App\Actions\Categories;

use App\Data\Categories\SaveSubcategoryData;
use App\Models\Subcategory;

class UpdateSubcategoryAction
{
    public function handle(Subcategory $subcategory, SaveSubcategoryData $data): Subcategory
    {
        $subcategory->update(['name' => $data->name]);

        return $subcategory;
    }
}
