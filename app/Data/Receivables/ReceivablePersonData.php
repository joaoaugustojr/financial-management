<?php

namespace App\Data\Receivables;

use Spatie\LaravelData\Data;

class ReceivablePersonData extends Data
{
    /**
     * @param  list<ReceivableItemData>  $items  newest first
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $openCents,
        public int $receivedCents,
        public array $items,
    ) {}
}
