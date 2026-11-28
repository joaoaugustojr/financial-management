<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\PaymentMonth;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<PaymentMonth>
 */
class PaymentMonthFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'payment_month' => '2027-01-01',
        ];
    }

    /**
     * Bills and incomes need their month to exist; factories open it on demand.
     */
    public static function ensureOpened(int $accountId, string $month): void
    {
        DB::table('payment_months')->insertOrIgnore([
            'account_id' => $accountId,
            'payment_month' => $month,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
