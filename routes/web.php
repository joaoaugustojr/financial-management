<?php

use App\Enums\InstallmentOrigin;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CardStatementController;
use App\Http\Controllers\CardTransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChartsController;
use App\Http\Controllers\DescriptionLinkController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InstallmentPlanController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MonthController;
use App\Http\Controllers\PaymentSourceController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ProjectionController;
use App\Http\Controllers\ReceivablesController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\RecurringIncomeController;
use App\Http\Controllers\RepaymentController;
use App\Http\Controllers\SubcategoryController;
use App\Models\InstallmentPlan;
use App\Support\Months\Month;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

// Card and invoice-split plans come from imports and are not edited here.
Route::bind('manualInstallmentPlan', fn (string $id) => InstallmentPlan::where('origin', InstallmentOrigin::Manual)->findOrFail($id));

// {month} must be opened by the current account; {period} may not be opened yet.
Route::pattern('month', Month::PATTERN);
Route::pattern('period', Month::PATTERN);

Route::middleware(['auth'])->group(function () {
    Route::controller(MonthController::class)->group(function () {
        Route::get('dashboard', 'current')->name('dashboard');
        Route::get('months/{period}', 'show')->name('months.show');
        Route::post('months', 'store')->name('months.store');
        Route::delete('months/{month}', 'destroy')->name('months.destroy');
    });

    Route::controller(BillController::class)->group(function () {
        Route::post('months/{month}/bills', 'store')->name('bills.store');
        Route::patch('bills/{bill}', 'update')->name('bills.update');
        Route::patch('bills/{bill}/paid', 'paid')->name('bills.paid');
        Route::delete('bills/{bill}', 'destroy')->name('bills.destroy');
    });

    Route::controller(IncomeController::class)->group(function () {
        Route::post('months/{month}/incomes', 'store')->name('incomes.store');
        Route::patch('incomes/{income}', 'update')->name('incomes.update');
        Route::patch('incomes/{income}/received', 'received')->name('incomes.received');
        Route::delete('incomes/{income}', 'destroy')->name('incomes.destroy');
    });

    Route::controller(CardStatementController::class)->group(function () {
        Route::get('imports', 'create')->name('card-statements.create');
        Route::post('months/{month}/card-statements', 'store')->middleware('throttle:10,1')->name('card-statements.store');
        Route::patch('card-statements/{cardStatement}/paid', 'paid')->name('card-statements.paid');
        Route::post('card-statements/{cardStatement}/split', 'split')->name('card-statements.split');
        Route::delete('card-statements/{cardStatement}/split', 'unsplit')->name('card-statements.unsplit');
    });

    Route::controller(LoanController::class)->group(function () {
        Route::post('loans', 'store')->name('loans.store');
        Route::patch('loans/{loan}', 'update')->name('loans.update');
        Route::delete('loans/{loan}', 'destroy')->name('loans.destroy');
    });

    Route::controller(RepaymentController::class)->group(function () {
        Route::post('repayments', 'store')->name('repayments.store');
        Route::delete('repayments/{repayment}', 'destroy')->name('repayments.destroy');
    });

    Route::get('projection', [ProjectionController::class, 'index'])->name('projection.index');
    Route::get('charts', [ChartsController::class, 'index'])->name('charts.index');
    Route::get('receivables', [ReceivablesController::class, 'index'])->name('receivables.index');

    Route::patch('card-transactions/classification', [CardTransactionController::class, 'categorize'])->name('card-transactions.categorize');

    Route::controller(CategoryController::class)->group(function () {
        Route::get('categories', 'index')->name('categories.index');
        Route::post('categories', 'store')->name('categories.store');
        Route::put('categories/order', 'reorder')->name('categories.reorder');
        Route::patch('categories/{category}', 'update')->name('categories.update');
        Route::patch('categories/{category}/archived', 'archived')->name('categories.archived');
    });

    Route::controller(SubcategoryController::class)->group(function () {
        Route::post('categories/{category}/subcategories', 'store')->name('subcategories.store');
        Route::put('categories/{category}/subcategories/order', 'reorder')->name('subcategories.reorder');
        Route::patch('subcategories/{subcategory}', 'update')->name('subcategories.update');
        Route::patch('subcategories/{subcategory}/archived', 'archived')->name('subcategories.archived');
    });

    Route::controller(PersonController::class)->group(function () {
        Route::get('people', 'index')->name('people.index');
        Route::post('people', 'store')->name('people.store');
        Route::patch('people/{person}', 'update')->name('people.update');
        Route::patch('people/{person}/archived', 'archived')->name('people.archived');
    });

    Route::controller(PaymentSourceController::class)->group(function () {
        Route::get('payment-sources', 'index')->name('payment-sources.index');
        Route::post('payment-sources', 'store')->name('payment-sources.store');
        Route::patch('payment-sources/{paymentSource}', 'update')->name('payment-sources.update');
        Route::patch('payment-sources/{paymentSource}/archived', 'archived')->name('payment-sources.archived');
    });

    Route::controller(RecurringBillController::class)->group(function () {
        Route::get('recurring-bills', 'index')->name('recurring-bills.index');
        Route::post('recurring-bills', 'store')->name('recurring-bills.store');
        Route::patch('recurring-bills/{recurringBill}', 'update')->name('recurring-bills.update');
        Route::patch('recurring-bills/{recurringBill}/active', 'active')->name('recurring-bills.active');
        Route::delete('recurring-bills/{recurringBill}', 'destroy')->name('recurring-bills.destroy');
    });

    Route::controller(InstallmentPlanController::class)->group(function () {
        Route::get('installment-plans', 'index')->name('installment-plans.index');
        Route::post('installment-plans', 'store')->name('installment-plans.store');
        Route::patch('installment-plans/{manualInstallmentPlan}', 'update')->name('installment-plans.update');
        Route::delete('installment-plans/{manualInstallmentPlan}', 'destroy')->name('installment-plans.destroy');
    });

    Route::controller(DescriptionLinkController::class)->group(function () {
        Route::get('description-links', 'index')->name('description-links.index');
        Route::patch('description-links/{descriptionLink}', 'update')->name('description-links.update');
        Route::delete('description-links/{descriptionLink}', 'destroy')->name('description-links.destroy');
    });

    Route::controller(RecurringIncomeController::class)->group(function () {
        Route::get('recurring-incomes', 'index')->name('recurring-incomes.index');
        Route::post('recurring-incomes', 'store')->name('recurring-incomes.store');
        Route::patch('recurring-incomes/{recurringIncome}', 'update')->name('recurring-incomes.update');
        Route::patch('recurring-incomes/{recurringIncome}/active', 'active')->name('recurring-incomes.active');
        Route::delete('recurring-incomes/{recurringIncome}', 'destroy')->name('recurring-incomes.destroy');
    });
});

require __DIR__.'/settings.php';
