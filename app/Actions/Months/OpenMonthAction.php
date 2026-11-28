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
use Illuminate\Database\Eloquent\Builder;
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

            $this->copyRecurringBills($month);
            $this->copyInstallments($month);
            $this->copyRecurringIncomes($month);

            return $paymentMonth;
        });
    }

    private function copyRecurringBills(CarbonImmutable $month): void
    {
        $copied = Bill::where('payment_month', $month)->whereNotNull('recurring_bill_id')->pluck('recurring_bill_id');

        RecurringBill::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $this->activeIn($query, $month))
            ->whereNotIn('id', $copied)
            ->each(fn (RecurringBill $recurring) => Bill::create([
                'payment_month' => $month,
                'name' => $recurring->name,
                'subcategory_id' => $recurring->subcategory_id,
                'person_id' => $recurring->person_id,
                'payment_source_id' => $recurring->payment_source_id,
                'expected_cents' => $recurring->expected_cents,
                'due_date' => $this->dayIn($month, $recurring->due_day),
                'recurring_bill_id' => $recurring->id,
            ]));
    }

    /**
     * Only manual plans become a bill; card and invoice-split parcels live inside the card invoice.
     */
    private function copyInstallments(CarbonImmutable $month): void
    {
        $copied = Bill::where('payment_month', $month)->whereNotNull('installment_plan_id')->pluck('installment_plan_id');

        InstallmentPlan::query()
            ->where('origin', InstallmentOrigin::Manual)
            ->where('first_month', '<=', $month)
            ->whereNotIn('id', $copied)
            ->each(function (InstallmentPlan $plan) use ($month): void {
                if ($plan->schedule()->numberIn($month) === null) {
                    return;
                }

                Bill::create([
                    'payment_month' => $month,
                    'name' => $plan->name,
                    'subcategory_id' => $plan->subcategory_id,
                    'person_id' => $plan->person_id,
                    'payment_source_id' => $plan->payment_source_id,
                    'expected_cents' => $plan->installment_cents,
                    'due_date' => $this->dayIn($month, (int) $plan->due_day),
                    'installment_plan_id' => $plan->id,
                ]);
            });
    }

    private function copyRecurringIncomes(CarbonImmutable $month): void
    {
        $copied = Income::where('payment_month', $month)->whereNotNull('recurring_income_id')->pluck('recurring_income_id');

        RecurringIncome::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $this->activeIn($query, $month))
            ->whereNotIn('id', $copied)
            ->each(fn (RecurringIncome $recurring) => Income::create([
                'payment_month' => $month,
                'name' => $recurring->name,
                'expected_cents' => $recurring->expected_cents,
                'expected_on' => $this->dayIn($month, $recurring->day_of_month),
                'recurring_income_id' => $recurring->id,
            ]));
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
