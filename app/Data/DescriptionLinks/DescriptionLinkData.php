<?php

namespace App\Data\DescriptionLinks;

use App\Models\DescriptionLink;
use Spatie\LaravelData\Data;

class DescriptionLinkData extends Data
{
    public function __construct(
        public int $id,
        public string $description,
        public int $subcategoryId,
        public ?int $personId,
        public ?int $reimbursedById,
    ) {}

    public static function fromModel(DescriptionLink $link): self
    {
        return new self(
            id: $link->id,
            description: $link->description,
            subcategoryId: (int) $link->subcategory_id,
            personId: $link->person_id,
            reimbursedById: $link->reimbursed_by_id,
        );
    }
}
