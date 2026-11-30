<?php

namespace App\Data\DescriptionLinks;

use App\Support\Tenancy\TenantRule;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SaveDescriptionLinkData extends Data
{
    public function __construct(
        public int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'subcategory_id' => ['required', 'integer', TenantRule::exists('subcategories')],
            'person_id' => ['nullable', 'integer', TenantRule::exists('people')],
            'reimbursed_by_id' => ['nullable', 'integer', TenantRule::exists('people')],
        ];
    }
}
