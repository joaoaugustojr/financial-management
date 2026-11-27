<?php

namespace App\Data\People;

use App\Models\Person;
use Spatie\LaravelData\Data;

class PersonData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $archived,
    ) {}

    public static function fromModel(Person $person): self
    {
        return new self($person->id, $person->name, $person->archived_at !== null);
    }
}
