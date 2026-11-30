<?php

namespace App\Actions\CardStatements;

use App\Data\CardStatements\ImportCardStatementData;
use App\Data\CardStatements\ImportResultData;
use App\Models\CardStatement;
use App\Models\DescriptionLink;
use App\Models\PaymentMonth;
use App\Models\PaymentSource;
use App\Support\CardStatements\CardDescription;
use App\Support\CardStatements\NubankStatementParser;
use App\Support\CardStatements\StatementLine;
use App\Support\Months\Month;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ImportCardStatementAction
{
    public function __construct(
        private NubankStatementParser $parser,
        private AttachCardInstallmentAction $attachInstallment,
    ) {}

    /**
     * Adds the file's transactions to the card's invoice of the month, creating the
     * invoice on the first import. Rows already imported are skipped, so the same
     * file (or a fuller export of it) can be sent again and never overwrites a
     * categorization. New rows whose description has a link arrive categorized, and
     * installment lines are tied to their card installment plan.
     */
    public function handle(PaymentMonth $month, ImportCardStatementData $data): ImportResultData
    {
        $card = PaymentSource::findOrFail($data->paymentSourceId);

        try {
            $lines = $this->parser->parse($data->file->getContent());
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['file' => 'O arquivo não é um CSV de fatura do Nubank.']);
        }

        return DB::transaction(function () use ($month, $card, $lines): ImportResultData {
            $statement = CardStatement::firstOrCreate(
                ['payment_month' => $month->payment_month, 'payment_source_id' => $card->id],
                ['due_date' => Month::dayIn($month->payment_month, (int) $card->due_day)],
            );

            $keys = array_map(fn (StatementLine $line) => CardDescription::key($line->description), $lines);
            $links = DescriptionLink::whereIn('description', array_filter($keys))->get()->keyBy('description');
            $imported = 0;

            foreach ($lines as $index => $line) {
                $link = $links->get((string) $keys[$index]);

                $transaction = $statement->transactions()->firstOrCreate([
                    'posted_on' => $line->postedOn,
                    'description' => $line->description,
                    'amount_cents' => $line->amountCents,
                    'occurrence' => $line->occurrence,
                ], [
                    'installment_number' => $line->installmentNumber,
                    'installments_count' => $line->installmentsCount,
                    ...($link?->cardClassificationAttributes() ?? []),
                    'is_from_link' => $link !== null,
                ]);

                if (! $transaction->wasRecentlyCreated) {
                    continue;
                }

                $this->attachInstallment->handle($transaction, $statement);
                $imported++;
            }

            return new ImportResultData($imported, count($lines) - $imported);
        });
    }
}
