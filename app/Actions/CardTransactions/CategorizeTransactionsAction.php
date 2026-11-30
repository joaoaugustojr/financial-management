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
     * Classifies the given transactions and remembers the choice for each of their
     * descriptions, so the next import arrives categorized. The latest choice wins.
     */
    public function handle(CategorizeTransactionsData $data): void
    {
        $classification = [
            'subcategory_id' => $data->subcategoryId,
            'person_id' => $data->personId,
            'reimbursed_by_id' => $data->reimbursedById,
        ];

        DB::transaction(function () use ($data, $classification): void {
            $transactions = CardTransaction::whereKey($data->ids)->get();

            CardTransaction::whereKey($transactions->modelKeys())->update([...$classification, 'is_from_link' => false]);

            $transactions->map(fn (CardTransaction $transaction) => DescriptionKey::from($transaction->description))
                ->filter()
                ->unique()
                ->each(fn (string $key) => DescriptionLink::updateOrCreate(['description' => $key], $classification));
        });
    }
}
