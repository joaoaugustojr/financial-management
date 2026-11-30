<?php

namespace App\Support\Projection;

use App\Support\Installments\InstallmentSchedule;
use Carbon\CarbonImmutable;

/**
 * One amount that repeats over a range of months on a projection row: a recurring bill or
 * income, an installment plan, or a real amount from a month already opened.
 */
final readonly class ProjectedCharge
{
    public function __construct(
        public string $row,
        public int $cents,
        public CarbonImmutable $from,
        public ?CarbonImmutable $until = null,
        public ?InstallmentSchedule $schedule = null,
        public bool $isOnCard = false,
        public bool $isActual = false,
    ) {}

    public static function installments(string $row, int $cents, InstallmentSchedule $schedule): self
    {
        return new self($row, $cents, $schedule->firstMonth, $schedule->lastMonth(), $schedule);
    }

    /**
     * A real amount of an opened month; the schedule only labels it with k/n.
     */
    public static function actual(string $row, int $cents, CarbonImmutable $month, ?InstallmentSchedule $schedule = null): self
    {
        return new self($row, $cents, $month, $month, $schedule, isActual: true);
    }

    public function isActiveIn(CarbonImmutable $month): bool
    {
        return $month->gte($this->from) && ($this->until === null || $month->lte($this->until));
    }

    public function installmentIn(CarbonImmutable $month): ?string
    {
        $number = $this->schedule?->numberIn($month);

        return $number === null ? null : "{$number}/{$this->schedule->count}";
    }
}
