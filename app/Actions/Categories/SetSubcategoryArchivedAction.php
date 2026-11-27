<?php

namespace App\Actions\Categories;

use App\Models\Subcategory;

class SetSubcategoryArchivedAction
{
    public function handle(Subcategory $subcategory, bool $archived): Subcategory
    {
        $subcategory->update(['archived_at' => $archived ? now() : null]);

        return $subcategory;
    }
}
