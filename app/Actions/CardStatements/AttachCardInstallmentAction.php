<?php

namespace App\Actions\CardStatements;

use App\Enums\InstallmentOrigin;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\InstallmentPlan;
use App\Support\CardStatements\CardInstallment;
use App\Support\CardStatements\DescriptionKey;
use App\Support\CardStatements\NubankStatementParser;
use Carbon\CarbonImmutable;

class AttachCardInstallmentAction
{
    /**
     * Ties a newly imported "Parcela k/n" line to its card installment plan: the plan of the
     * same purchase (same description, card, count, first month and amount up to rounding)
     * that has no parcel on this invoice yet, or a new plan starting k − 1 months back.
     * A parcel of a known plan takes the classification of the plan's previous parcel, and
     * a parcel of an invoice split goes to that plan under "Encargos financeiros".
     */
    public function handle(CardTransaction $transaction, CardStatement $statement): void
    {
        $number = $transaction->installment_number;
        $count = (int) $transaction->installments_count;

        if ($number === null || $count > 600 || $transaction->amount_cents <= 0) {
            return;
        }

        $key = DescriptionKey::from($transaction->description) ?? $transaction->description;
        $firstMonth = CardInstallment::firstMonth($statement->payment_month, $number);

        $split = $this->closest($transaction, $statement, $firstMonth, InstallmentOrigin::InvoiceSplit);

        if ($split !== null) {
            $transaction->fill([
                'subcategory_id' => $split->subcategory_id,
                'person_id' => null,
                'reimbursed_by_id' => null,
                'is_from_link' => true,
            ]);
            $transaction->installment_plan_id = $split->id;
            $transaction->save();

            return;
        }

        $plan = $this->closest($transaction, $statement, $firstMonth, InstallmentOrigin::Card, $key);

        if ($plan === null) {
            $plan = new InstallmentPlan([
                'name' => mb_substr(trim((string) preg_replace(NubankStatementParser::INSTALLMENT_PATTERN, '', $transaction->description)), 0, 80),
                'subcategory_id' => $transaction->subcategory_id,
                'person_id' => $transaction->person_id,
                'payment_source_id' => $statement->payment_source_id,
                'installment_cents' => $transaction->amount_cents,
                'installments_count' => $count,
                'first_month' => $firstMonth,
            ]);
            $plan->forceFill(['origin' => InstallmentOrigin::Card, 'description_key' => $key])->save();
        } else {
            $previous = $plan->cardTransactions()->whereNotNull('subcategory_id')->latest('posted_on')->latest('id')->first();

            if ($previous !== null) {
                $transaction->fill([...$previous->cardClassificationAttributes(), 'is_from_link' => true]);
            }
        }

        $transaction->installment_plan_id = $plan->id;
        $transaction->save();
    }

    /**
     * The plan of this parcel: same card, count and first month, amount up to rounding, and
     * no parcel on this invoice yet. Card plans also match the description; an invoice
     * split's parcels carry the bank's own wording, so only the numbers identify them.
     */
    private function closest(CardTransaction $transaction, CardStatement $statement, CarbonImmutable $firstMonth, InstallmentOrigin $origin, ?string $key = null): ?InstallmentPlan
    {
        $count = (int) $transaction->installments_count;

        return InstallmentPlan::query()
            ->where('origin', $origin)
            ->where('payment_source_id', $statement->payment_source_id)
            ->when($key !== null, fn ($query) => $query->where('description_key', $key))
            ->where('installments_count', $count)
            ->where('first_month', $firstMonth)
            ->whereDoesntHave('cardTransactions', fn ($query) => $query->where('card_statement_id', $statement->id))
            ->orderBy('id')
            ->get()
            ->filter(fn (InstallmentPlan $plan) => CardInstallment::isSameParcel($plan->installment_cents, $transaction->amount_cents, $count))
            ->sortBy(fn (InstallmentPlan $plan) => abs($plan->installment_cents - $transaction->amount_cents))
            ->first();
    }
}
