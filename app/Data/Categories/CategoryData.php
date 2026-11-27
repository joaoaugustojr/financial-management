<?php

namespace App\Data\Categories;

use App\Models\Category;
use Spatie\LaravelData\Data;

class CategoryData extends Data
{
    /**
     * @param  list<SubcategoryData>  $subcategories
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $icon,
        public bool $archived,
        public array $subcategories,
    ) {}

    public static function fromModel(Category $category): self
    {
        return new self(
            id: $category->id,
            name: $category->name,
            icon: $category->icon->value,
            archived: $category->archived_at !== null,
            subcategories: array_values($category->subcategories->map(SubcategoryData::fromModel(...))->all()),
        );
    }
}
