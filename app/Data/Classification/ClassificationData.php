<?php

namespace App\Data\Classification;

use App\Enums\CategoryIcon;
use App\Enums\PaymentKind;
use App\Models\Bill;
use App\Models\InstallmentPlan;
use App\Models\RecurringBill;
use Spatie\LaravelData\Data;

class ClassificationData extends Data
{
    public function __construct(
        public int $subcategoryId,
        public string $subcategoryName,
        public string $categoryName,
        public CategoryIcon $categoryIcon,
        public ?int $personId,
        public ?string $personName,
        public int $paymentSourceId,
        public string $paymentSourceName,
        public PaymentKind $paymentKind,
    ) {}

    /**
     * Query the model with `withClassification()`.
     */
    public static function fromModel(Bill|RecurringBill|InstallmentPlan $model): self
    {
        $subcategory = $model->subcategory;

        return new self(
            subcategoryId: $subcategory->id,
            subcategoryName: $subcategory->name,
            categoryName: $subcategory->category->name,
            categoryIcon: $subcategory->category->icon,
            personId: $model->person?->id,
            personName: $model->person?->name,
            paymentSourceId: $model->paymentSource->id,
            paymentSourceName: $model->paymentSource->name,
            paymentKind: $model->paymentSource->kind,
        );
    }
}
