<?php

namespace App\Data\Categories;

use App\Enums\CategoryIcon;
use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Data;

class SaveCategoryData extends Data
{
    public function __construct(
        public string $name,
        public CategoryIcon $icon,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return ['name' => TenantRule::uniqueName('categories', 'category')];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['name.unique' => 'Já existe uma categoria com esse nome.'];
    }
}
