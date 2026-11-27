<?php

namespace App\Data\Categories;

use App\Enums\CategoryIcon;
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
        public CategoryIcon $icon,
        public bool $archived,
        public array $subcategories,
    ) {}

    public static function fromModel(Category $category): self
    {
        return new self(
            id: $category->id,
            name: $category->name,
            icon: $category->icon,
            archived: $category->isArchived(),
            subcategories: array_values($category->subcategories->map(SubcategoryData::fromModel(...))->all()),
        );
    }
}
