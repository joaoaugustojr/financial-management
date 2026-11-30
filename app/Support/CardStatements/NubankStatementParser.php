<?php

namespace App\Support\CardStatements;

use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use SplTempFileObject;

/**
 * Reads the Nubank card statement CSV: `date,title,amount`, ISO dates and Brazilian
 * amounts with a spaced sign for credits ("- 1,23"). Messages carry line numbers only,
 * never the file's content.
 */
final class NubankStatementParser
{
    private const HEADER = ['date', 'title', 'amount'];

    /** The previous invoice being paid; it is not a charge of this one. */
    private const PAYMENT_TITLE = 'Pagamento recebido';

    public const INSTALLMENT_PATTERN = '/ - Parcela (\d{1,3})\/(\d{1,3})$/';

    /**
     * An invoice paid in installments ("Parcelamento de Fatura (15/Janeiro) - 1/3"). The
     * bank writes it twice on the next invoice: the parcel as a charge, and the balance
     * carried from the split invoice as a credit that only cancels that balance.
     */
    private const INVOICE_SPLIT_PATTERN = '/^Parcelamento de Fatura \(.*\) - (\d{1,3})\/(\d{1,3})$/';

    /**
     * @return list<StatementLine>
     *
     * @throws InvalidArgumentException when the file is not a Nubank statement
     */
    public function parse(string $contents): array
    {
        $file = new SplTempFileObject;
        $file->fwrite((string) preg_replace('/^\xEF\xBB\xBF/', '', $contents));
        $file->rewind();

        if ($file->fgetcsv(escape: '') !== self::HEADER) {
            throw new InvalidArgumentException('Unexpected header.');
        }

        $lines = [];
        $seen = [];
        $lineNumber = 1;

        while (($row = $file->fgetcsv(escape: '')) !== false) {
            $lineNumber++;

            if ($row === [null]) {
                continue;
            }

            $line = $this->line($row, $lineNumber, $seen);

            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<string, int>  $seen  how many identical rows came before, keyed by row
     */
    private function line(array $row, int $lineNumber, array &$seen): ?StatementLine
    {
        if (count($row) !== 3) {
            throw new InvalidArgumentException("Line {$lineNumber} does not have three columns.");
        }

        [$date, $title, $amount] = array_map(fn (?string $cell) => trim((string) $cell), $row);

        if ($title === self::PAYMENT_TITLE) {
            return null;
        }

        $postedOn = CarbonImmutable::createFromFormat('!Y-m-d', $date) ?: null;

        if ($postedOn === null || $postedOn->toDateString() !== $date || $title === '') {
            throw new InvalidArgumentException("Line {$lineNumber} has an invalid date or title.");
        }

        $description = mb_substr($title, 0, 255);
        $amountCents = $this->cents($amount, $lineNumber);
        $isInvoiceSplit = preg_match(self::INVOICE_SPLIT_PATTERN, $description, $match) === 1;

        if ($isInvoiceSplit && $amountCents < 0) {
            return null;
        }

        $installment = ($isInvoiceSplit || preg_match(self::INSTALLMENT_PATTERN, $description, $match) === 1)
            && (int) $match[1] >= 1 && (int) $match[1] <= (int) $match[2]
            ? [(int) $match[1], (int) $match[2]]
            : [null, null];

        $key = "{$date}|{$description}|{$amountCents}";
        $seen[$key] = ($seen[$key] ?? 0) + 1;

        return new StatementLine($postedOn, $description, $amountCents, $installment[0], $installment[1], $seen[$key]);
    }

    private function cents(string $amount, int $lineNumber): int
    {
        $isCredit = str_starts_with($amount, '-');

        try {
            $cents = Money::toCents(ltrim($amount, '- '));
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException("Line {$lineNumber} has an invalid amount.");
        }

        return $isCredit ? -$cents : $cents;
    }
}
