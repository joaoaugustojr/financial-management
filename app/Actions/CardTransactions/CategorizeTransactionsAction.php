<?php

namespace App\Actions\CardTransactions;

use App\Data\CardTransactions\CategorizeTransactionsData;
use App\Enums\InstallmentOrigin;
use App\Models\CardTransaction;
use App\Models\DescriptionLink;
use App\Models\InstallmentPlan;
use App\Support\CardStatements\CardDescription;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CategorizeTransactionsAction
{
    /**
     * Classifies the given transactions and remembers the result for each of their
     * descriptions once it has a subcategory, so the next import arrives categorized.
     * The latest choice wins. Their card installment plans follow the subcategory and person.
     */
    public function handle(CategorizeTransactionsData $data): void
    {
        $changes = $data->except('ids')->toArray();

        DB::transaction(function () use ($data, $changes): void {
            CardTransaction::whereKey($data->ids)->update([...$changes, 'is_from_link' => false]);

            $planChanges = Arr::only($changes, ['subcategory_id', 'person_id']);

            if ($planChanges !== []) {
                InstallmentPlan::where('origin', InstallmentOrigin::Card)
                    ->whereIn('id', CardTransaction::whereKey($data->ids)->whereNotNull('installment_plan_id')->select('installment_plan_id'))
                    ->update($planChanges);
            }

            CardTransaction::whereKey($data->ids)->whereNotNull('subcategory_id')->get()->toBase()
                ->groupBy(fn (CardTransaction $transaction) => (string) CardDescription::key($transaction->description))
                ->except('')
                ->each(fn ($transactions, string $key) => DescriptionLink::updateOrCreate(
                    ['description' => $key],
                    $transactions->first()->cardClassificationAttributes(),
                ));
        });
    }
}
