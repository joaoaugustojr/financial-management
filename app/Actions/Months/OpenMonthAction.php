<?php

namespace App\Actions\Months;

use App\Enums\InstallmentOrigin;
use App\Models\Bill;
use App\Models\Income;
use App\Models\InstallmentPlan;
use App\Models\PaymentMonth;
use App\Models\RecurringBill;
use App\Models\RecurringIncome;
use App\Support\Months\Month;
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
     * and recurring incomes. Running it again (the month's "Sincronizar") adds what is
     * missing and brings unpaid copies up to date with the registry, never their amounts.
     * Whatever goes on a card whose invoice is imported is left out: it reaches the month inside
     * that invoice. Rows someone else pays back stay out too: they only reach "A receber".
     */
    public function handle(CarbonImmutable $month): PaymentMonth
    {
        return DB::transaction(function () use ($month): PaymentMonth {
            $paymentMonth = PaymentMonth::firstOrCreate(['payment_month' => $month]);

            $this->refreshUnpaid($month);

            $this->copyMissing($month, Bill::class, 'recurring_bill_id',
                RecurringBill::query()->where('is_active', true)->whereNull('reimbursed_by_id')->whereRelation('paymentSource', 'imports_statements', false)->where(fn (Builder $query) => $this->activeIn($query, $month))->get(),
                fn (RecurringBill $recurring) => [
                    ...$recurring->classificationAttributes(),
                    'name' => $recurring->name,
                    'expected_cents' => $recurring->expected_cents,
                    'due_date' => Month::dayIn($month, $recurring->due_day),
                ]);

            // Only manual plans become a bill; card and invoice-split parcels live inside the card invoice.
            $this->copyMissing($month, Bill::class, 'installment_plan_id',
                InstallmentPlan::query()->where('origin', InstallmentOrigin::Manual)->whereNull('reimbursed_by_id')->whereRelation('paymentSource', 'imports_statements', false)->where('first_month', '<=', $month)->get()
                    ->filter(fn (InstallmentPlan $plan) => $plan->schedule()->numberIn($month) !== null),
                fn (InstallmentPlan $plan) => [
                    ...$plan->classificationAttributes(),
                    'name' => $plan->name,
                    'expected_cents' => $plan->installment_cents,
                    'due_date' => Month::dayIn($month, (int) $plan->due_day),
                ]);

            $this->copyMissing($month, Income::class, 'recurring_income_id',
                RecurringIncome::query()->where('is_active', true)->where(fn (Builder $query) => $this->activeIn($query, $month))->get(),
                fn (RecurringIncome $recurring) => [
                    'name' => $recurring->name,
                    'expected_cents' => $recurring->expected_cents,
                    'expected_on' => Month::dayIn($month, $recurring->day_of_month),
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
     * Name, classification and due date of unpaid bills follow their registry row again,
     * e.g. after its payment source changed. Amounts and paid bills are never touched.
     */
    private function refreshUnpaid(CarbonImmutable $month): void
    {
        $bills = Bill::query()->where('payment_month', $month)->whereNull('paid_on')
            ->where(fn (Builder $query) => $query->whereNotNull('recurring_bill_id')->orWhereNotNull('installment_plan_id'))
            ->with(['recurringBill', 'installmentPlan'])
            ->get();

        foreach ($bills as $bill) {
            $origin = $bill->recurringBill ?? $bill->installmentPlan;

            if ($origin === null) {
                continue;
            }

            $dueDay = $origin instanceof RecurringBill ? $origin->due_day : (int) $origin->due_day;

            $bill->update([
                ...$origin->classificationAttributes(),
                'name' => $origin->name,
                'due_date' => Month::dayIn($month, $dueDay),
            ]);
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
}
