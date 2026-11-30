<?php

namespace App\Actions\CardStatements;

use App\Enums\InstallmentOrigin;
use App\Models\CardStatement;
use App\Models\CardTransaction;
use App\Models\InstallmentPlan;
use App\Support\CardStatements\CardInstallment;
use App\Support\CardStatements\DescriptionKey;
use App\Support\CardStatements\NubankStatementParser;

class AttachCardInstallmentAction
{
    /**
     * Ties a newly imported "Parcela k/n" line to its card installment plan: the plan of the
     * same purchase (same description, card, count, first month and amount up to rounding)
     * that has no parcel on this invoice yet, or a new plan starting k − 1 months back.
     * A parcel of a known plan takes the classification of the plan's previous parcel.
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

        $plan = InstallmentPlan::query()
            ->where('origin', InstallmentOrigin::Card)
            ->where('payment_source_id', $statement->payment_source_id)
            ->where('description_key', $key)
            ->where('installments_count', $count)
            ->where('first_month', $firstMonth)
            ->whereDoesntHave('cardTransactions', fn ($query) => $query->where('card_statement_id', $statement->id))
            ->orderBy('id')
            ->get()
            ->filter(fn (InstallmentPlan $plan) => CardInstallment::isSameParcel($plan->installment_cents, $transaction->amount_cents, $count))
            ->sortBy(fn (InstallmentPlan $plan) => abs($plan->installment_cents - $transaction->amount_cents))
            ->first();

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
}
