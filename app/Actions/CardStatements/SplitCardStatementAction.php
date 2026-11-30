<?php

namespace App\Actions\CardStatements;

use App\Data\CardStatements\SplitCardStatementData;
use App\Enums\CategoryIcon;
use App\Enums\InstallmentOrigin;
use App\Models\CardStatement;
use App\Models\Category;
use App\Models\InstallmentPlan;
use App\Support\Months\Month;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SplitCardStatementAction
{
    /**
     * Pays the invoice in installments: this month keeps only the down payment, and an
     * invoice-split plan puts one parcel on each of the next invoices, under the
     * "Encargos financeiros" category (created on first use).
     */
    public function handle(CardStatement $statement, SplitCardStatementData $data): InstallmentPlan
    {
        $totalCents = (int) $statement->transactions()->sum('amount_cents');

        $error = $statement->splitRefusal($totalCents)
            ?? ($data->downPaymentCents >= $totalCents ? 'A entrada precisa ser menor que o valor da fatura.' : null);

        if ($error !== null) {
            throw ValidationException::withMessages(['down_payment' => $error]);
        }

        return DB::transaction(function () use ($statement, $data): InstallmentPlan {
            $subcategoryId = $this->financialChargesSubcategoryId();

            $plan = new InstallmentPlan([
                'name' => mb_substr("Fatura {$statement->paymentSource->name} · ".Month::format($statement->payment_month), 0, 80),
                'subcategory_id' => $subcategoryId,
                'payment_source_id' => $statement->payment_source_id,
                'installment_cents' => $data->installmentCents,
                'installments_count' => $data->installmentsCount,
                'first_month' => $statement->payment_month->addMonthNoOverflow(),
            ]);
            $plan->forceFill(['origin' => InstallmentOrigin::InvoiceSplit])->save();

            $statement->update(['down_payment_cents' => $data->downPaymentCents, 'split_plan_id' => $plan->id]);

            return $plan;
        });
    }

    /**
     * Where invoice-split parcels go: the subcategory of the last split, so a rename or a
     * move in the registry is kept, or "Encargos financeiros → Parcelamento de fatura"
     * created the first time.
     */
    private function financialChargesSubcategoryId(): int
    {
        $previous = InstallmentPlan::where('origin', InstallmentOrigin::InvoiceSplit)->latest('id')->value('subcategory_id');

        if ($previous !== null) {
            return (int) $previous;
        }

        $category = Category::firstOrCreate(['name' => 'Encargos financeiros'], ['icon' => CategoryIcon::Tag]);

        return $category->subcategories()->firstOrCreate(['name' => 'Parcelamento de fatura'])->id;
    }
}
