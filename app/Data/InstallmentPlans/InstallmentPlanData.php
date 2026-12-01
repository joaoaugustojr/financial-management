<?php

namespace App\Data\InstallmentPlans;

use App\Data\Classification\ClassificationData;
use App\Enums\InstallmentOrigin;
use App\Models\InstallmentPlan;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class InstallmentPlanData extends Data
{
    public function __construct(
        public int $id,
        public InstallmentOrigin $origin,
        public string $name,
        public ?ClassificationData $classification,
        public ?int $reimbursedById,
        public int $installmentCents,
        public int $installmentsCount,
        public int $dueCount,
        public string $firstMonth,
        public string $lastMonth,
        public ?int $dueDay,
    ) {}

    public static function fromModel(InstallmentPlan $plan, CarbonImmutable $today): self
    {
        $schedule = $plan->schedule();

        return new self(
            id: $plan->id,
            origin: $plan->origin,
            name: $plan->name,
            classification: $plan->subcategory_id === null ? null : ClassificationData::fromModel($plan),
            reimbursedById: $plan->reimbursed_by_id,
            installmentCents: $plan->installment_cents,
            installmentsCount: $plan->installments_count,
            dueCount: $schedule->dueUpTo($today->startOfMonth()),
            firstMonth: $plan->first_month->toDateString(),
            lastMonth: $schedule->lastMonth()->toDateString(),
            dueDay: $plan->due_day,
        );
    }
}
