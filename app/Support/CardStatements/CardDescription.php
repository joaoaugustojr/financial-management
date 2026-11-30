<?php

namespace App\Support\CardStatements;

use Illuminate\Support\Str;

/**
 * What a card invoice line's description says beyond its text: which parcel it is, the
 * name to show, and the key a categorization is remembered by.
 */
final class CardDescription
{
    private const PARCEL_PATTERN = '/ - Parcela (\d{1,3})\/(\d{1,3})$/';

    /**
     * An invoice paid in installments ("Parcelamento de Fatura (15/Janeiro) - 1/3"). The
     * bank writes it twice on the next invoice: the parcel as a charge, and the balance
     * carried from the split invoice as a credit that only cancels that balance.
     */
    private const INVOICE_SPLIT_PATTERN = '/^(Parcelamento de Fatura \(.*\)) - (\d{1,3})\/(\d{1,3})$/';

    public static function isInvoiceSplit(string $description): bool
    {
        return preg_match(self::INVOICE_SPLIT_PATTERN, $description) === 1;
    }

    /**
     * The parcel position k/n, or null when the line is not a parcel (or k is outside 1..n).
     *
     * @return array{int, int}|null
     */
    public static function installment(string $description): ?array
    {
        $position = preg_match(self::INVOICE_SPLIT_PATTERN, $description, $match) === 1
            ? [$match[2], $match[3]]
            : (preg_match(self::PARCEL_PATTERN, $description, $match) === 1 ? [$match[1], $match[2]] : null);

        if ($position === null) {
            return null;
        }

        [$number, $count] = array_map(intval(...), $position);

        return $number >= 1 && $number <= $count ? [$number, $count] : null;
    }

    /**
     * The description without its parcel suffix: "Loja X - Parcela 2/3" → "Loja X".
     */
    public static function name(string $description): string
    {
        return trim((string) preg_replace([self::PARCEL_PATTERN, self::INVOICE_SPLIT_PATTERN], ['', '$1'], $description));
    }

    /**
     * The link key: the name without accents, case, punctuation or number-only words, so
     * "Loja X - Parcela 2/3" and "LOJA  X" share one link. Null when only numbers are left.
     */
    public static function key(string $description): ?string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii(self::name($description))), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($words, fn (string $word) => ! ctype_digit($word));

        return $words === [] ? null : mb_substr(implode(' ', $words), 0, 255);
    }

    /**
     * What lines of one purchase or store are grouped by: the link key, or the raw
     * description when it has none.
     */
    public static function groupKey(string $description): string
    {
        return self::key($description) ?? $description;
    }
}
