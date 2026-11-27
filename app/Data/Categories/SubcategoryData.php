<?php

namespace App\Data\Categories;

use App\Models\Subcategory;
use Spatie\LaravelData\Data;

class SubcategoryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $archived,
    ) {}

    public static function fromModel(Subcategory $subcategory): self
    {
        return new self(
            id: $subcategory->id,
            name: $subcategory->name,
            archived: $subcategory->archived_at !== null,
        );
    }
}
