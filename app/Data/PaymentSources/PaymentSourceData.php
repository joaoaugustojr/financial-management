<?php

namespace App\Data\PaymentSources;

use App\Enums\PaymentKind;
use App\Models\PaymentSource;
use Spatie\LaravelData\Data;

class PaymentSourceData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public PaymentKind $kind,
        public ?int $closingDay,
        public ?int $dueDay,
        public bool $importsStatements,
        public bool $archived,
    ) {}

    public static function fromModel(PaymentSource $source): self
    {
        return new self(
            id: $source->id,
            name: $source->name,
            kind: $source->kind,
            closingDay: $source->closing_day,
            dueDay: $source->due_day,
            importsStatements: $source->imports_statements,
            archived: $source->isArchived(),
        );
    }
}
