<?php

namespace App\Data\Charts;

use App\Data\Casts\MonthCast;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

/**
 * The charts page's query string: how many months the curve covers and which month the
 * cards look at.
 */
class ChartsFilterData extends Data
{
    public const PERIODS = [3, 6, 12];

    public function __construct(
        public int $period = 6,
        #[WithCast(MonthCast::class)]
        public ?CarbonImmutable $month = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'period' => ['nullable', 'integer', 'in:'.implode(',', self::PERIODS)],
            'month' => ['nullable', 'date_format:Y-m'],
        ];
    }
}
