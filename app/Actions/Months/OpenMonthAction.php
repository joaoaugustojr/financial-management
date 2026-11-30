<?php

namespace App\Actions\Months;

use App\Enums\InstallmentOrigin;
use App\Models\Bill;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OpenMonthAction
{
    /**
     * Opens the payment month and copies in its recurring bills, manual installments
     * and recurring incomes. Running it again only adds what is still missing.
     */
    public function handle(CarbonImmutable $month): PaymentMonth
    {
        return DB::transaction(function () use ($month): PaymentMonth {
            $paymentMonth = PaymentMonth::firstOrCreate(['payment_month' => $month]);

            $this->copyMissing($month, Bill::class, 'recurring_bill_id',
                RecurringBill::query()->where('is_active', true)->where(fn (Builder $query) => $this->activeIn($query, $month))->get(),
                fn (RecurringBill $recurring) => [
                    ...$recurring->classificationAttributes(),
                    'name' => $recurring->name,
                    'expected_cents' => $recurring->expected_cents,
                    'due_date' => $this->dayIn($month, $recurring->due_day),
                ]);

            // Only manual plans become a bill; card and invoice-split parcels live inside the card invoice.
            $this->copyMissing($month, Bill::class, 'installment_plan_id',
                InstallmentPlan::query()->where('origin', InstallmentOrigin::Manual)->where('first_month', '<=', $month)->get()
                    ->filter(fn (InstallmentPlan $plan) => $plan->schedule()->numberIn($month) !== null),
                fn (InstallmentPlan $plan) => [
                    ...$plan->classificationAttributes(),
                    'name' => $plan->name,
                    'expected_cents' => $plan->installment_cents,
                    'due_date' => $this->dayIn($month, (int) $plan->due_day),
                ]);

            $this->copyMissing($month, Income::class, 'recurring_income_id',
                RecurringIncome::query()->where('is_active', true)->where(fn (Builder $query) => $this->activeIn($query, $month))->get(),
                fn (RecurringIncome $recurring) => [
                    'name' => $recurring->name,
                    'expected_cents' => $recurring->expected_cents,
                    'expected_on' => $this->dayIn($month, $recurring->day_of_month),
                ]);

            return $paymentMonth;
        });
    }

    /**
     * Creates a month row for every source not copied into the month yet.
     *
     * @template TSource of Model
     *
     * @param  class-string<Bill|Income>  $row
     * @param  Collection<int, TSource>  $sources
     * @param  Closure(TSource): array<string, mixed>  $attributes
     */
    private function copyMissing(CarbonImmutable $month, string $row, string $originColumn, Collection $sources, Closure $attributes): void
    {
        $copied = $row::where('payment_month', $month)->whereNotNull($originColumn)->pluck($originColumn);

        foreach ($sources as $source) {
            if ($copied->contains($source->getKey())) {
                continue;
            }

            $row::create([...$attributes($source), 'payment_month' => $month, $originColumn => $source->getKey()]);
        }
    }

    /**
     * @param  Builder<RecurringBill>|Builder<RecurringIncome>  $query
     */
    private function activeIn(Builder $query, CarbonImmutable $month): void
    {
        $query->where('starts_month', '<=', $month)
            ->where(fn (Builder $query) => $query->whereNull('ends_month')->orWhere('ends_month', '>=', $month));
    }

    /**
     * Day 31 in a 30-day month (or February) falls on the month's last day.
     */
    private function dayIn(CarbonImmutable $month, int $day): CarbonImmutable
    {
        return $month->setDay(min($day, $month->daysInMonth));
    }
}
