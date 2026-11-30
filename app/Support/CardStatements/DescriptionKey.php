<?php

namespace App\Support\CardStatements;

use Illuminate\Support\Str;

/**
 * The key a categorization is remembered by: the bank description without the
 * installment suffix, accents, case, punctuation or number-only words, so
 * "Loja X - Parcela 2/3" and "LOJA  X" share one link.
 */
final class DescriptionKey
{
    /**
     * Null when nothing meaningful is left (a description made only of numbers).
     */
    public static function from(string $description): ?string
    {
        $withoutInstallment = (string) preg_replace(NubankStatementParser::INSTALLMENT_PATTERN, '', $description);
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($withoutInstallment)), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($words, fn (string $word) => ! ctype_digit($word));

        return $words === [] ? null : mb_substr(implode(' ', $words), 0, 255);
    }
}
