<?php

namespace App\Actions\CardTransactions;

use App\Data\CardTransactions\CategorizeTransactionsData;
use App\Models\CardTransaction;
use App\Models\DescriptionLink;
use App\Support\CardStatements\DescriptionKey;
use Illuminate\Support\Facades\DB;

class CategorizeTransactionsAction
{
    /**
     * Classifies the given transactions and remembers the result for each of their
     * descriptions once it has a subcategory, so the next import arrives categorized.
     * The latest choice wins.
     */
    public function handle(CategorizeTransactionsData $data): void
    {
        $changes = $data->except('ids')->toArray();

        DB::transaction(function () use ($data, $changes): void {
            CardTransaction::whereKey($data->ids)->update([...$changes, 'is_from_link' => false]);

            CardTransaction::whereKey($data->ids)->whereNotNull('subcategory_id')->get()->toBase()
                ->groupBy(fn (CardTransaction $transaction) => (string) DescriptionKey::from($transaction->description))
                ->except('')
                ->each(fn ($transactions, string $key) => DescriptionLink::updateOrCreate(
                    ['description' => $key],
                    $transactions->first()->cardClassificationAttributes(),
                ));
        });
    }
}
