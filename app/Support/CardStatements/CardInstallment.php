<?php

namespace App\Support\CardStatements;

use Carbon\CarbonImmutable;

/**
 * How a "Parcela k/n" line on a card invoice relates to the purchase it belongs to.
 */
final class CardInstallment
{
    /**
     * The payment month of parcel 1, counted back from parcel k on this invoice.
     */
    public static function firstMonth(CarbonImmutable $paymentMonth, int $number): CarbonImmutable
    {
        return $paymentMonth->subMonthsNoOverflow($number - 1);
    }

    /**
     * Banks round the parcels, so one purchase's parcels differ by less than one cent per parcel.
     */
    public static function isSameParcel(int $planCents, int $amountCents, int $count): bool
    {
        return abs($planCents - $amountCents) < $count;
    }
}
