<?php

namespace App\Data\People;

use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Data;

class SavePersonData extends Data
{
    public function __construct(
        public string $name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return ['name' => TenantRule::uniqueName('people', 'person')];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['name.unique' => 'Já existe uma pessoa com esse nome.'];
    }
}
