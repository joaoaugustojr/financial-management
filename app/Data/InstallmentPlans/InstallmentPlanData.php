<?php

namespace App\Data\InstallmentPlans;

use App\Models\InstallmentPlan;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class InstallmentPlanData extends Data
{
    public function __construct(
        public int $id,
        public string $origin,
        public string $name,
        public int $subcategoryId,
        public string $subcategoryName,
        public string $categoryName,
        public string $categoryIcon,
        public ?int $personId,
        public ?string $personName,
        public int $paymentSourceId,
        public string $paymentSourceName,
        public string $paymentKind,
        public int $installmentCents,
        public int $installmentsCount,
        public int $dueCount,
        public string $firstMonth,
        public string $lastMonth,
        public ?int $dueDay,
    ) {}

    /**
     * `dueCount` is how many installments are due up to `$today`'s month.
     */
    public static function fromModel(InstallmentPlan $plan, CarbonImmutable $today): self
    {
        $schedule = $plan->schedule();
        $subcategory = $plan->subcategory;

        return new self(
            id: $plan->id,
            origin: $plan->origin->value,
            name: $plan->name,
            subcategoryId: $plan->subcategory_id,
            subcategoryName: $subcategory->name,
            categoryName: $subcategory->category->name,
            categoryIcon: $subcategory->category->icon->value,
            personId: $plan->person_id,
            personName: $plan->person?->name,
            paymentSourceId: $plan->payment_source_id,
            paymentSourceName: $plan->paymentSource->name,
            paymentKind: $plan->paymentSource->kind->value,
            installmentCents: $plan->installment_cents,
            installmentsCount: $plan->installments_count,
            dueCount: $schedule->dueUpTo($today),
            firstMonth: $plan->first_month->toDateString(),
            lastMonth: $schedule->lastMonth()->toDateString(),
            dueDay: $plan->due_day,
        );
    }
}
