<?php

namespace App\Data\People;

use App\Models\Person;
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
        $person = request()->route('person');

        return [
            'name' => ['bail', 'required', 'string', 'max:60', TenantRule::unique('people', 'name', $person instanceof Person ? $person->id : null)],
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
        return ['name.unique' => 'Já existe uma pessoa com esse nome.'];
    }
}
