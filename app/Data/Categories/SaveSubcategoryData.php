<?php

namespace App\Data\Categories;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class SaveSubcategoryData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * Unique inside the parent category (route-bound, so already tenant scoped).
     *
     * @return array<string, mixed>
     */
    public static function rules(ValidationContext $context): array
    {
        $subcategory = request()->route('subcategory');
        $category = request()->route('category');
        $categoryId = $subcategory instanceof Subcategory
            ? $subcategory->category_id
            : ($category instanceof Category ? $category->id : null);

        return [
            // Overrides the inferred rules for `name`, so length is checked here, before the unique query.
            'name' => [
                'bail',
                'required',
                'string',
                'max:60',
                Rule::unique('subcategories', 'name')
                    ->where('category_id', $categoryId)
                    ->ignore($subcategory instanceof Subcategory ? $subcategory->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['name' => 'nome'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['name.unique' => 'Já existe uma subcategoria com esse nome nesta categoria.'];
    }
}
