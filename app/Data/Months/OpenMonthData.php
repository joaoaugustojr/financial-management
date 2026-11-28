<?php

namespace App\Data\Months;

use App\Data\Casts\MonthCast;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

class OpenMonthData extends Data
{
    public function __construct(
        #[WithCast(MonthCast::class)]
        public CarbonImmutable $month,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
        ];
    }
}
