<?php

namespace App\Data\Categories;

use App\Models\Category;
use App\Models\Subcategory;
use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Data;

class SaveSubcategoryData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * Unique inside the parent category.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $subcategory = request()->route('subcategory');
        $category = request()->route('category');
        $categoryId = $subcategory instanceof Subcategory
            ? $subcategory->category_id
            : ($category instanceof Category ? $category->id : null);

        return ['name' => TenantRule::uniqueName('subcategories', 'subcategory', ['category_id' => $categoryId])];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['name.unique' => 'Já existe uma subcategoria com esse nome nesta categoria.'];
    }
}
