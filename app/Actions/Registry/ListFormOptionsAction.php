<?php

namespace App\Actions\Registry;

use App\Actions\Categories\ListCategoriesAction;
use App\Actions\PaymentSources\ListPaymentSourcesAction;
use App\Actions\People\ListPeopleAction;
use App\Data\Categories\CategoryData;
use App\Data\PaymentSources\PaymentSourceData;
use App\Data\People\PersonData;

/**
 * Active subcategories (grouped by category), people and payment sources for the
 * pickers of every form that classifies money.
 */
class ListFormOptionsAction
{
    public function __construct(
        private ListCategoriesAction $categories,
        private ListPeopleAction $people,
        private ListPaymentSourcesAction $paymentSources,
    ) {}

    /**
     * @return array{categories: list<CategoryData>, people: list<PersonData>, paymentSources: list<PaymentSourceData>}
     */
    public function handle(): array
    {
        return [
            'categories' => array_values($this->categories->handle()->map(CategoryData::fromModel(...))->all()),
            'people' => array_values($this->people->handle()->map(PersonData::fromModel(...))->all()),
            'paymentSources' => array_values($this->paymentSources->handle()->map(PaymentSourceData::fromModel(...))->all()),
        ];
    }
}
