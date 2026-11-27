<?php

namespace App\Data\Categories;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

class ReorderData extends Data
{
    /**
     * @param  list<int>  $ids  in the new order
     */
    public function __construct(
        #[Min(1)]
        public array $ids,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
