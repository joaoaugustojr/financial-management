<?php

namespace App\Data\Categories;

use App\Enums\CategoryIcon;
use App\Models\Category;
use App\Support\Tenancy\CurrentAccount;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class SaveCategoryData extends Data
{
    public function __construct(
        public string $name,
        public CategoryIcon $icon,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(ValidationContext $context): array
    {
        $category = request()->route('category');

        return [
            // Overrides the inferred rules for `name`, so length is checked here, before the unique query.
            'name' => [
                'bail',
                'required',
                'string',
                'max:60',
                Rule::unique('categories', 'name')
                    ->where('account_id', app(CurrentAccount::class)->id())
                    ->ignore($category instanceof Category ? $category->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['name' => 'nome', 'icon' => 'ícone'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['name.unique' => 'Já existe uma categoria com esse nome.'];
    }
}
